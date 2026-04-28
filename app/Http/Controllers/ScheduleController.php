<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Group;
use App\Models\GroupSession;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $weekStart = $request->week
            ? Carbon::parse($request->week)->startOfWeek(Carbon::MONDAY)
            : Carbon::today()->startOfWeek(Carbon::MONDAY);

        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        // Auto-conduct sessions whose end time has already passed
        GroupSession::autoConductPast();

        // Auto-fill this week from group schedules (only for past/current weeks to avoid
        // flooding the future; for future weeks the manager uses the generate panel)
        if ($weekStart->lte(Carbon::today()->startOfWeek(Carbon::MONDAY)->addWeek())) {
            $activeGroups = Group::whereNotIn('status', ['future', 'completed', 'cancelled'])
                ->whereNotNull('schedule')
                ->get();
            foreach ($activeGroups as $grp) {
                GroupSession::generateFromSchedule($grp, $weekStart, $weekEnd);
            }
        }

        $authUser      = auth()->user();
        $isTeacherRole = $authUser->isTeacher();
        $myTeacher     = $isTeacherRole ? $authUser->teacher : null;

        $query = GroupSession::with([
                'group' => fn($q) => $q->with(['teacher', 'classroom'])->withCount('activeStudents'),
                'classroom',
            ])
            ->withCount('studentAttendances')
            ->whereBetween('scheduled_at', [$weekStart, $weekEnd->copy()->endOfDay()])
            ->orderBy('scheduled_at');

        // Teachers only see their own sessions — filters are locked to their teacher_id
        if ($myTeacher) {
            $query->whereHas('group', fn($q) => $q->where('teacher_id', $myTeacher->id));
        } else {
            if ($request->filled('group_id'))   $query->where('group_id', $request->group_id);
            if ($request->filled('teacher_id')) $query->whereHas('group', fn($q) => $q->where('teacher_id', $request->teacher_id));
        }

        $sessions = $query->get();

        // Load classrooms early — needed for stats, conflict detection, and the view
        $classrooms         = Classroom::orderBy('name')->get();
        $centerDefaultClsId = $classrooms->firstWhere('is_default', true)?->id;

        // Week health stats
        // no_classroom uses the full effective chain: session → group → centre default
        $stats = [
            'total'            => $sessions->count(),
            'conducted'        => $sessions->where('status', 'conducted')->count(),
            'skipped'          => $sessions->where('status', 'skipped')->count(),
            'scheduled'        => $sessions->where('status', 'scheduled')->count(),
            'no_classroom'     => $sessions->whereIn('status', ['scheduled', 'conducted'])
                                           ->filter(fn($s) => !($s->classroom_id
                                               ?? $s->group?->classroom_id
                                               ?? $centerDefaultClsId))->count(),
            'needs_attendance' => $sessions->where('status', 'conducted')
                                           ->where('student_attendances_count', 0)->count(),
        ];

        // Build 7 day buckets (Mon–Sun)
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[$i] = ['date' => $weekStart->copy()->addDays($i), 'sessions' => collect()];
        }
        foreach ($sessions as $session) {
            $idx = $session->scheduled_at->dayOfWeekIso - 1; // 1=Mon→0, 7=Sun→6
            $days[$idx]['sessions']->push($session);
        }

        $groups        = Group::whereNotIn('status', ['completed','cancelled'])->orderBy('code')->get();
        $teachers      = Teacher::active()->orderBy('full_name')->get();
        $prevWeek      = $weekStart->copy()->subWeek()->toDateString();
        $nextWeek      = $weekStart->copy()->addWeek()->toDateString();
        $isCurrentWeek = $weekStart->isSameDay(Carbon::today()->startOfWeek(Carbon::MONDAY));

        // ── Conflict detection ────────────────────────────────────────────
        $activeClassroomCount = $classrooms->where('is_active', true)->count();
        $classroomMap         = $classrooms->keyBy('id');

        // Build a flat index of session data for O(n²) conflict scan
        $flat = $sessions
            ->whereNotIn('status', ['cancelled', 'skipped'])
            ->map(fn($s) => [
                'id'           => $s->id,
                'cls_id'       => $s->classroom_id ?? $s->group?->classroom_id ?? $centerDefaultClsId,
                'start'        => $s->scheduled_at->timestamp,
                'end'          => $s->scheduled_at->timestamp + ($s->duration_min ?? 90) * 60,
                'students'     => $s->group?->active_students_count ?? 0,
                'group_code'   => $s->group?->code ?? '?',
            ])
            ->values();

        $conflicts = []; // session_id => [['type'=>…,'text'=>…], …]

        foreach ($flat as $a) {
            $msgs = [];

            // 1. Capacity: student count > classroom capacity
            if ($a['cls_id'] && isset($classroomMap[$a['cls_id']])) {
                $cap = $classroomMap[$a['cls_id']]->capacity;
                if ($a['students'] > $cap) {
                    $msgs[] = [
                        'type' => 'capacity',
                        'text' => "{$a['students']} élèves / capacité {$cap}",
                    ];
                }
            }

            $concurrentCount = 0;
            foreach ($flat as $b) {
                if ($a['id'] === $b['id']) continue;
                // Overlap check
                if ($a['start'] < $b['end'] && $b['start'] < $a['end']) {
                    $concurrentCount++;
                    // 2. Same classroom double-booking (avoid duplicate: only flag on the lower id)
                    if ($a['cls_id'] && $a['cls_id'] === $b['cls_id'] && $a['id'] < $b['id']) {
                        // Flag both sessions
                        $conflicts[$b['id']][] = [
                            'type' => 'double',
                            'text' => "Salle occupée en même temps par {$a['group_code']}",
                        ];
                        $msgs[] = [
                            'type' => 'double',
                            'text' => "Salle occupée en même temps par {$b['group_code']}",
                        ];
                    }
                }
            }

            // 3. Overload: more concurrent sessions than active classrooms
            if ($activeClassroomCount > 0 && ($concurrentCount + 1) > $activeClassroomCount) {
                $msgs[] = [
                    'type' => 'overload',
                    'text' => ($concurrentCount + 1).' groupes simultanés / '.$activeClassroomCount.' salles',
                ];
            }

            if ($msgs) {
                $conflicts[$a['id']] = array_merge($conflicts[$a['id']] ?? [], $msgs);
            }
        }
        // ─────────────────────────────────────────────────────────────────

        // Skipped sessions without a compensation/makeup yet
        $skippedQuery = GroupSession::with(['group.teacher'])
            ->where('status', 'skipped')
            ->whereDoesntHave('compensatedBy')
            ->orderBy('scheduled_at', 'desc');

        if ($myTeacher) {
            $skippedQuery->whereHas('group', fn($q) => $q->where('teacher_id', $myTeacher->id));
        }

        $skippedPending = $skippedQuery->get();

        return view('schedule.index', compact(
            'days', 'weekStart', 'weekEnd', 'groups', 'teachers', 'classrooms',
            'prevWeek', 'nextWeek', 'stats', 'isCurrentWeek',
            'isTeacherRole', 'myTeacher', 'conflicts', 'centerDefaultClsId',
            'skippedPending'
        ));
    }
}
