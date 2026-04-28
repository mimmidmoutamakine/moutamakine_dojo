<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupSession;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TeacherPortalController extends Controller
{
    public function index()
    {
        $user    = auth()->user();
        $teacher = $user->teacher;

        if (!$teacher) {
            return view('teacher.no-profile');
        }

        $today     = Carbon::today();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd   = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        // Today's sessions
        $todaySessions = GroupSession::with(['group.activeStudents', 'studentAttendances'])
            ->whereHas('group', fn($q) => $q->where('teacher_id', $teacher->id))
            ->whereDate('scheduled_at', $today)
            ->orderBy('scheduled_at')
            ->get();

        // This week's sessions
        $weekSessions = GroupSession::with(['group', 'studentAttendances'])
            ->whereHas('group', fn($q) => $q->where('teacher_id', $teacher->id))
            ->whereBetween('scheduled_at', [$weekStart, $weekEnd->endOfDay()])
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy(fn($s) => $s->scheduled_at->dayOfWeekIso - 1); // 0=Mon

        // Sessions that need notes (conducted but no topic set)
        $needsNotes = GroupSession::whereHas('group', fn($q) => $q->where('teacher_id', $teacher->id))
            ->where('status', 'conducted')
            ->whereNull('topic')
            ->orderByDesc('conducted_at')
            ->limit(5)
            ->get();

        // Monthly stats
        $monthStart = $today->copy()->startOfMonth();
        $monthSessions = GroupSession::whereHas('group', fn($q) => $q->where('teacher_id', $teacher->id))
            ->where('scheduled_at', '>=', $monthStart)
            ->get();

        $stats = [
            'this_month_conducted' => $monthSessions->where('status', 'conducted')->count(),
            'this_month_skipped'   => $monthSessions->where('status', 'skipped')->count(),
            'today_count'          => $todaySessions->count(),
            'week_count'           => $weekSessions->flatten()->count(),
        ];

        $dayLabels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

        return view('teacher.dashboard', compact(
            'teacher', 'todaySessions', 'weekSessions',
            'needsNotes', 'stats', 'dayLabels', 'today', 'weekStart', 'weekEnd'
        ));
    }

    /** Teacher's student roster with attendance stats */
    public function students()
    {
        $user    = auth()->user();
        $teacher = $user->teacher;

        if (!$teacher) {
            return view('teacher.no-profile');
        }

        $groups = Group::with('activeStudents')
            ->where('teacher_id', $teacher->id)
            ->whereIn('status', ['intro', 'active'])
            ->orderBy('code')
            ->get();

        $studentIds = $groups->pluck('activeStudents')->flatten()->pluck('id')->unique();

        // Aggregate stats per student (total sessions, present/absent/late)
        $stats = StudentAttendance::whereIn('student_id', $studentIds)
            ->selectRaw("student_id,
                COUNT(*) as total,
                SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status='absent'  THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status='late'    THEN 1 ELSE 0 END) as late_count")
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        // Recent conducted sessions across teacher's groups
        $groupIds        = $groups->pluck('id');
        $recentSessionIds = GroupSession::whereIn('group_id', $groupIds)
            ->where('status', 'conducted')
            ->orderByDesc('scheduled_at')
            ->limit(50)
            ->pluck('id');

        $recentAtt = StudentAttendance::whereIn('group_session_id', $recentSessionIds)
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('group_session_id')
            ->get()
            ->groupBy('student_id')
            ->map(fn($r) => $r->take(5));

        return view('teacher.students', compact('groups', 'teacher', 'stats', 'recentAtt'));
    }

    /** Save session notes (topic + notes) — teacher only */
    public function saveNotes(Request $request, GroupSession $session)
    {
        $request->validate([
            'topic' => 'nullable|string|max:200',
            'notes' => 'nullable|string|max:2000',
        ]);

        // Verify teacher owns this session
        $teacher = auth()->user()->teacher;
        abort_unless($teacher && $session->group?->teacher_id === $teacher->id, 403);

        $session->update([
            'topic' => $request->topic,
            'notes' => $request->notes,
        ]);

        return back()->with('success', 'Notes de cours enregistrées.');
    }
}
