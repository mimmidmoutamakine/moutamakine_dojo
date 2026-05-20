<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Group;
use App\Models\Teacher;
use App\Models\Formation;
use App\Models\GroupSession;
use App\Models\GroupLevelConfig;
use App\Models\LeadCampaign;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function index(Request $request)
    {
        $query = Group::with(['teacher', 'levelConfigs'])
            ->withCount(['activeStudents', 'sessions'])
            ->withCount(['sessions as skipped_count' => fn($q) => $q->where('status','skipped')]);

        if ($request->filled('status'))     $query->where('status', $request->status);
        if ($request->filled('language'))   $query->where('language', $request->language);
        if ($request->filled('teacher_id')) $query->where('teacher_id', $request->teacher_id);
        if ($request->filled('search'))     $query->where('code', 'like', '%'.$request->search.'%');

        $groups   = $query->orderBy('code')->paginate(20)->withQueryString();
        $teachers = Teacher::active()->orderBy('full_name')->get();

        $stats = [
            'total'  => Group::count(),
            'active' => Group::where('status', 'active')->count(),
            'intro'  => Group::where('status', 'intro')->count(),
            'future' => Group::where('status', 'future')->count(),
        ];

        return view('groups.index', compact('groups', 'teachers', 'stats'));
    }

    public function create()
    {
        $teachers   = Teacher::active()->orderBy('full_name')->get();
        $classrooms = Classroom::active()->orderBy('name')->get();
        return view('groups.create', compact('teachers', 'classrooms'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'                => 'required|string|max:20|unique:groups,code',
            'type'                => 'required|in:language,misc',
            'course_name'         => 'required_if:type,misc|nullable|string|max:100',
            'language'            => 'required_if:type,language|nullable|string|max:10',
            'teacher_id'          => 'required|exists:teachers,id',
            'classroom_id'        => 'nullable|exists:classrooms,id',
            'planned_threshold'   => 'integer|min:1|max:50',
            'session_duration_min'=> 'integer|min:30',
            'launch_date'         => 'nullable|date',
            'notes'               => 'nullable|string',
            // Level configs
            'levels'              => 'required|array|min:1',
            'levels.*.level'      => 'required|string|max:20',
            'levels.*.months'     => 'required|integer|min:1|max:36',
            'levels.*.monthly_price' => 'required|numeric|min:0',
            'levels.*.pack_price' => 'nullable|numeric|min:0',
            'levels.*.is_start'   => 'nullable|boolean',
        ]);

        $levels     = $data['levels'];
        $launchDate = $data['launch_date'] ? \Carbon\Carbon::parse($data['launch_date']) : null;
        unset($data['levels'], $data['launch_date']);

        // Starting level index (first marked, or first level by default)
        $startIdx = 0;
        foreach ($levels as $i => $lv) {
            if (!empty($lv['is_start'])) { $startIdx = $i; break; }
        }

        // Derive starting level's price for group cache
        $startLevel = $levels[$startIdx];

        $group = Group::create($data + [
            'status'        => 'future',
            'level'         => $startLevel['level'],
            'monthly_price' => $startLevel['monthly_price'],
            'level_months'  => $startLevel['months'],
            'launch_date'   => $launchDate,
        ]);

        // Save level configs
        foreach ($levels as $i => $lv) {
            $isPast   = $i < $startIdx;   // levels before start → already completed
            $isCurrent = $i === $startIdx;

            $group->levelConfigs()->create([
                'level'         => $lv['level'],
                'order'         => $i,
                'months'        => $lv['months'],
                'monthly_price' => $lv['monthly_price'],
                'pack_price'    => $lv['pack_price'] ?: null,
                'started_at'    => ($isPast || $isCurrent) ? ($launchDate ?? now()) : null,
                'completed_at'  => $isPast ? ($launchDate ?? now()) : null,
            ]);

            // Create pack for each level
            if (!empty($lv['pack_price'])) {
                $group->packs()->create([
                    'label'      => 'Pack '.$lv['level'],
                    'months'     => $lv['months'],
                    'price'      => $lv['pack_price'],
                    'is_default' => $isCurrent,
                ]);
            }
        }

        // Auto-create campaign
        LeadCampaign::create([
            'group_id' => $group->id,
            'name'     => 'Campagne '.$group->code,
            'status'   => 'open',
        ]);

        // Compensation
        if ($request->filled('compensation_model')) {
            $group->teacherCompensation()->create([
                'teacher_id' => $group->teacher_id,
                'model'      => $request->compensation_model,
                'amount'     => $request->compensation_amount ?? 0,
                'percentage' => $request->compensation_percentage,
            ]);
        }

        return redirect()->route('groups.show', $group)->with('success', 'Groupe créé avec succès.');
    }

    public function show(Group $group)
    {
        $group->load([
            'teacher', 'formation', 'packs', 'levelConfigs',
            'students.payments' => fn($q) => $q->orderBy('due_date', 'desc'),
            'sessions.classroom',
            'breaks',
            'teacherCompensation',
        ]);

        // NOTE: auto-advance removed — requires explicit confirmation via the UI banner.

        $allStudents     = $group->students;
        $activeStudents  = $allStudents->where('status', 'active')->values();
        $pausedStudents  = $allStudents->where('status', 'paused')->values();
        $droppedStudents = $allStudents->where('status', 'dropped')->values();

        $studentCount  = $activeStudents->count();
        $totalStudents = $allStudents->count();

        $allSessions = $group->sessions;
        $sessionStats = [
            'conducted' => $allSessions->where('status', 'conducted')->count(),
            'skipped'   => $allSessions->where('status', 'skipped')->count(),
            'upcoming'  => $allSessions->where('status', 'scheduled')
                               ->where('scheduled_at', '>=', now())->count(),
        ];

        $nextSession = $allSessions
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->sortBy('scheduled_at')->first();

        $lastSession = $allSessions
            ->where('status', 'conducted')
            ->sortByDesc('scheduled_at')->first();

        // Attendance rate (last 90 days)
        $since = now()->subDays(90);
        $recentSessionIds = $allSessions
            ->where('status', 'conducted')
            ->where('scheduled_at', '>=', $since)
            ->pluck('id');
        $attendanceRate = null;
        if ($recentSessionIds->count() > 0 && $studentCount > 0) {
            $totalSlots   = $recentSessionIds->count() * $studentCount;
            $presentCount = \App\Models\StudentAttendance::whereIn('group_session_id', $recentSessionIds)
                ->where('status', 'present')->count();
            $attendanceRate = $totalSlots > 0 ? round($presentCount / $totalSlots * 100) : null;
        }

        // Financial stats
        $today      = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd   = $today->copy()->endOfMonth();

        $allPayments = Payment::where('group_id', $group->id)->get();

        $financials = [
            'expected_month'  => (float) $group->monthly_price * $studentCount,
            'collected_month' => $allPayments
                ->filter(fn($p) => $p->paid_at && $p->paid_at->between($monthStart, $monthEnd))
                ->sum('amount_paid'),
            'overdue_count'   => $allPayments
                ->filter(fn($p) => !in_array($p->status, ['paid','waived','frozen']) && $p->due_date->lt($today))
                ->count(),
            'overdue_amount'  => $allPayments
                ->filter(fn($p) => !in_array($p->status, ['paid','waived','frozen']) && $p->due_date->lt($today))
                ->sum(fn($p) => max(0, (float)$p->amount_due - (float)$p->amount_paid)),
            'total_collected' => $allPayments->where('status', 'paid')->sum('amount_paid'),
            'frozen_count'    => $allPayments->where('status', 'frozen')->count(),
        ];

        // Recent sessions for display (last 5 + next 3)
        $upcomingSessions = $allSessions
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->sortBy('scheduled_at')->take(3)->values();
        $recentSessions = $allSessions
            ->whereIn('status', ['conducted','skipped','cancelled'])
            ->sortByDesc('scheduled_at')->take(5)->values();

        // ── Per-level session stats ────────────────────────────────────────
        // For each level config, count regular/intro sessions in its date window.
        // Progress = session-based (not calendar-based) to account for skips.
        $compensatedIds = $allSessions
            ->whereNotNull('compensates_session_id')
            ->pluck('compensates_session_id')
            ->flip(); // flip for O(1) lookup

        $orderedLevels = $group->levelConfigs->sortBy('order')->values();
        $levelSessionStats = [];

        foreach ($orderedLevels as $lv) {
            if (!$lv->started_at) {
                $levelSessionStats[$lv->id] = [
                    'conducted' => 0, 'skipped' => 0, 'pending' => 0, 'total' => 0,
                    'progress_pct' => 0,
                    'skipped_unrecovered' => [],
                ];
                continue;
            }
            // Range: started_at → completed_at (if done) OR expected_end_date (if active)
            $rangeEnd = $lv->completed_at
                ?? $lv->started_at->copy()->addMonths($lv->months)->addDays($lv->delay_days ?? 0);

            $lvSessions = $allSessions
                ->filter(fn($s) =>
                    in_array($s->type, ['regular', 'intro']) &&
                    $s->scheduled_at->gte($lv->started_at) &&
                    $s->scheduled_at->lte($rangeEnd)
                );

            $conducted = $lvSessions->where('status', 'conducted')->count();
            $skipped   = $lvSessions->where('status', 'skipped');
            $pending   = $lvSessions->where('status', 'scheduled')->count();
            $total     = $lvSessions->count();

            // Unrecovered = skipped sessions that have no compensation session pointing to them
            $skippedUnrecoveredList = $skipped
                ->filter(fn($s) => !isset($compensatedIds[$s->id]))
                ->values();

            $progress = $total > 0
                ? min(100, round($conducted / ($conducted + $skipped->count() + $pending) * 100))
                : 0;

            $levelSessionStats[$lv->id] = [
                'conducted'           => $conducted,
                'skipped'             => $skipped->count(),
                'pending'             => $pending,
                'total'               => $total,
                'progress_pct'        => $progress,
                'skipped_unrecovered' => $skippedUnrecoveredList,
            ];
        }

        // Global debt summary
        $totalDebt = collect($levelSessionStats)->sum('skipped') -
            $allSessions->where('type', 'compensation')->count();
        $totalDebt = max(0, $totalDebt);

        // ── Level state for advance banner ───────────────────────────────
        $currentLv      = $orderedLevels->first(fn($l) => $l->started_at && !$l->completed_at);
        $nextLv         = $currentLv
            ? $orderedLevels->first(fn($l) => !$l->started_at && $l->order > $currentLv->order)
            : null;
        $readyToAdvance = $currentLv && $nextLv && $currentLv->due_to_advance;

        return view('groups.show', compact(
            'group', 'studentCount', 'totalStudents', 'sessionStats',
            'activeStudents', 'pausedStudents', 'droppedStudents',
            'nextSession', 'lastSession', 'financials',
            'upcomingSessions', 'recentSessions', 'attendanceRate',
            'levelSessionStats', 'orderedLevels', 'totalDebt',
            'currentLv', 'nextLv', 'readyToAdvance'
        ));
    }

    /** Manual level advancement (requires explicit user action) */
    public function advanceLevel(Group $group)
    {
        if (!$group->next_level_config) {
            return back()->with('error', 'Aucun niveau suivant défini.');
        }

        $group->advanceLevel();

        return back()->with('success',
            'Groupe avancé au niveau '.$group->fresh()->level.' — paiements générés pour '.
            $group->activeStudents()->count().' étudiant(s).'
        );
    }

    /**
     * Reset level progression so $levelConfig becomes the active level.
     * Preceding levels get completed_at filled in (inferred from the date chain if missing).
     * Following levels get all dates cleared.
     */
    public function setCurrentLevel(Group $group, GroupLevelConfig $levelConfig)
    {
        $levels = $group->levelConfigs()->orderBy('order')->get();

        // Seed cursor from launch_date if available; individual levels' real dates take priority
        $cursor = $group->launch_date ? Carbon::parse($group->launch_date) : Carbon::today();

        foreach ($levels as $lv) {
            if ($lv->order < $levelConfig->order) {
                // Must be completed — preserve real dates where present, infer the rest
                $startedAt   = $lv->started_at   ?? $cursor->copy();
                $completedAt = $lv->completed_at ?? $startedAt->copy()->addMonths($lv->months);
                $lv->update(['started_at' => $startedAt, 'completed_at' => $completedAt]);
                $cursor = $completedAt->copy();     // next level inherits from here
            } elseif ($lv->order === $levelConfig->order) {
                // Target — active, no completion date
                $startedAt = $lv->started_at ?? $cursor->copy();
                $lv->update(['started_at' => $startedAt, 'completed_at' => null]);
            } else {
                // Future — clear completely
                $lv->update(['started_at' => null, 'completed_at' => null]);
            }
        }

        $group->update([
            'level'         => $levelConfig->level,
            'monthly_price' => $levelConfig->monthly_price,
        ]);

        return back()->with('success', 'Groupe repositionné sur le niveau ' . $levelConfig->level . '.');
    }

    public function loadDefaultLevels(Group $group)
    {
        if ($group->levelConfigs()->exists()) {
            return back()->with('error', 'Des niveaux existent déjà pour ce groupe.');
        }

        $defaults = [
            ['level' => 'A1', 'months' => 3, 'monthly_price' => 600],
            ['level' => 'A2', 'months' => 2, 'monthly_price' => 600],
            ['level' => 'B1', 'months' => 2, 'monthly_price' => 600],
            ['level' => 'B2', 'months' => 2, 'monthly_price' => 600],
            ['level' => 'C1', 'months' => 2, 'monthly_price' => 600],
            ['level' => 'C2', 'months' => 2, 'monthly_price' => 600],
        ];

        foreach ($defaults as $i => $d) {
            $group->levelConfigs()->create([
                'level'         => $d['level'],
                'order'         => $i,
                'months'        => $d['months'],
                'monthly_price' => $d['monthly_price'],
                'started_at'    => null,
                'completed_at'  => null,
            ]);
        }

        return back()->with('success', '6 niveaux créés avec les valeurs par défaut.');
    }

    public function storeLevelConfig(Request $request, Group $group)
    {
        $data = $request->validate([
            'level'         => 'required|string|max:10',
            'months'        => 'required|integer|min:1|max:36',
            'monthly_price' => 'required|numeric|min:0',
            'pack_price'    => 'nullable|numeric|min:0',
            'started_at'    => 'nullable|date',
            'completed_at'  => 'nullable|date',
        ]);

        $levelName = $data['level'] === 'custom'
            ? strtoupper(trim($request->input('level_custom', 'X')))
            : strtoupper(trim($data['level']));

        $order = $group->levelConfigs()->max('order') + 1;
        $group->levelConfigs()->create([
            'level'         => $levelName,
            'order'         => $order,
            'months'        => $data['months'],
            'monthly_price' => $data['monthly_price'],
            'pack_price'    => $data['pack_price'] ?? null,
            'started_at'    => $data['started_at'] ?? null,
            'completed_at'  => $data['completed_at'] ?? null,
        ]);

        $active = $group->levelConfigs()->whereNotNull('started_at')->whereNull('completed_at')->latest('order')->first();
        if ($active) {
            $group->update(['level' => $active->level, 'monthly_price' => $active->monthly_price]);
        }

        return back()->with('success', 'Niveau ajouté.');
    }

    public function updateLevelConfig(Request $request, Group $group, GroupLevelConfig $levelConfig)
    {
        $data = $request->validate([
            'level'         => 'required|string|max:10',
            'months'        => 'required|integer|min:1|max:36',
            'monthly_price' => 'required|numeric|min:0',
            'pack_price'    => 'nullable|numeric|min:0',
            'delay_days'    => 'nullable|integer|min:0|max:730',
            'delay_note'    => 'nullable|string|max:200',
            'started_at'    => 'nullable|date',
            'completed_at'  => 'nullable|date',
        ]);

        $levelConfig->update([
            'level'         => strtoupper(trim($data['level'])),
            'months'        => $data['months'],
            'monthly_price' => $data['monthly_price'],
            'pack_price'    => $data['pack_price'] ?? null,
            'delay_days'    => $data['delay_days'] ?? 0,
            'delay_note'    => $data['delay_note'] ?? null,
            'started_at'    => $data['started_at'] ?? null,
            'completed_at'  => $data['completed_at'] ?? null,
        ]);

        $active = $group->levelConfigs()->whereNotNull('started_at')->whereNull('completed_at')->latest('order')->first();
        if ($active) {
            $group->update(['level' => $active->level, 'monthly_price' => $active->monthly_price]);
        }

        return back()->with('success', 'Niveau mis à jour.');
    }

    public function destroyLevelConfig(Group $group, GroupLevelConfig $levelConfig)
    {
        $levelConfig->delete();
        return back()->with('success', 'Niveau supprimé.');
    }

    public function edit(Group $group)
    {
        $teachers   = Teacher::active()->orderBy('full_name')->get();
        $classrooms = Classroom::active()->orderBy('name')->get();
        return view('groups.edit', compact('group', 'teachers', 'classrooms'));
    }

    public function update(Request $request, Group $group)
    {
        $data = $request->validate([
            'code'                => 'required|string|max:20|unique:groups,code,'.$group->id,
            'language'            => 'nullable|string|max:10',
            'level'               => 'nullable|string|max:20',
            'teacher_id'          => 'required|exists:teachers,id',
            'classroom_id'        => 'nullable|exists:classrooms,id',
            'planned_threshold'   => 'integer|min:1',
            'session_duration_min'=> 'integer|min:30',
            'monthly_price'       => 'nullable|numeric|min:0',
            'launch_date'         => 'nullable|date',
            'end_date'            => 'nullable|date',
            'notes'               => 'nullable|string',
        ]);

        $oldPrice = (float) $group->monthly_price;
        $newPrice = isset($data['monthly_price']) ? (float) $data['monthly_price'] : $oldPrice;

        $group->update($data);

        // Backfill unpaid payments for this group to the new price
        if ($newPrice !== $oldPrice && $newPrice > 0) {
            \App\Models\Payment::where('group_id', $group->id)
                ->whereIn('status', ['pending', 'overdue'])
                ->where('amount_paid', 0)
                ->update(['amount_due' => $newPrice]);

            // Also sync the current level config price
            $group->levelConfigs()
                ->whereNotNull('started_at')
                ->whereNull('completed_at')
                ->update(['monthly_price' => $newPrice]);
        }

        return back()->with('success', 'Groupe mis à jour.');
    }

    public function destroy(Group $group)
    {
        $group->delete();
        return redirect()->route('groups.index')->with('success', 'Groupe supprimé.');
    }

    public function launch(Group $group)
    {
        $launchDate = $group->launch_date ?? today();
        $group->update(['status' => 'active', 'launch_date' => $launchDate]);

        // Set started_at on current level config if not set
        $current = $group->current_level_config;
        if ($current && !$current->started_at) {
            $current->update(['started_at' => $launchDate]);
        }

        $group->campaign?->update(['status' => 'active', 'started_at' => today()]);

        // Auto-generate sessions for next 8 weeks from launch date
        $from  = \Carbon\Carbon::parse($launchDate);
        $until = $from->copy()->addWeeks(8);
        $count = GroupSession::generateFromSchedule($group, $from, $until);

        $msg = 'Groupe lancé.';
        if ($count > 0) $msg .= " $count séance(s) planifiée(s) automatiquement.";
        return back()->with('success', $msg);
    }

    public function updateStatus(Request $request, Group $group)
    {
        $request->validate(['status' => 'required|in:future,intro,active,paused,completed,cancelled']);
        $group->update(['status' => $request->status]);
        return back()->with('success', 'Statut mis à jour.');
    }

    public function sessions(Group $group)
    {
        $sessions = $group->sessions()->with(['compensatesSession', 'compensatedBy'])->get();
        return view('groups.sessions', compact('group', 'sessions'));
    }

    public function scheduleBuilder(Group $group)
    {
        $classrooms = Classroom::active()->orderBy('name')->get();
        return view('groups.schedule_builder', compact('group', 'classrooms'));
    }

    /** Save the recurring weekly schedule and auto-seed the next 8 weeks */
    public function updateSchedule(Request $request, Group $group)
    {
        $request->validate([
            'schedule'                   => 'nullable|array',
            'schedule.*.day'             => 'required|in:Mon,Tue,Wed,Thu,Fri,Sat,Sun',
            'schedule.*.time'            => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'schedule.*.endTime'         => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'schedule.*.classroom_id'    => 'nullable|exists:classrooms,id',
        ]);

        $group->update(['schedule' => $request->schedule ?? []]);

        $count = 0;
        if (!empty($request->schedule) && !in_array($group->status, ['completed','cancelled'])) {
            $from  = \Carbon\Carbon::today();
            $until = $from->copy()->addWeeks(8);
            $count = GroupSession::generateFromSchedule($group, $from, $until);
        }

        $msg = 'Horaire mis à jour.';
        if ($count > 0) $msg .= " $count séance(s) créée(s) pour les 8 prochaines semaines.";
        return back()->with('success', $msg);
    }

    /** Bulk-generate sessions from the group's recurring schedule (manual/advanced) */
    public function generateSessions(Request $request, Group $group)
    {
        $request->validate([
            'from'  => 'required|date',
            'weeks' => 'required|integer|min:1|max:52',
        ]);

        if (empty($group->schedule)) {
            return back()->with('error', 'Aucun horaire défini pour ce groupe.');
        }

        $from  = \Carbon\Carbon::parse($request->from)->startOfDay();
        $until = $from->copy()->addWeeks((int) $request->weeks);
        $count = GroupSession::generateFromSchedule($group, $from, $until);

        return back()->with('success', "$count séance(s) générée(s).");
    }

    public function campaign(Group $group)
    {
        $campaign = $group->campaign ?? LeadCampaign::create([
            'group_id' => $group->id,
            'name'     => 'Campagne '.$group->code,
            'status'   => 'open',
        ]);

        return redirect()->route('campaigns.show', $campaign);
    }
}
