<x-layouts.app title="{{ $group->code }}">
<div class="space-y-5" x-data="{
    collectDialog: false,
    collectPayment: {},
    collectForm: { amount_paid: '', method: 'cash', notes: '' },
    openCollect(p) {
        this.collectPayment = p;
        this.collectForm = { amount_paid: p.remaining, method: 'cash', notes: '' };
        this.collectDialog = true;
    },
}">

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    {{-- ── "Ready to advance" banner ── --}}
    @if($readyToAdvance)
    <div class="flex items-center justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-emerald-800">Niveau {{ $currentLv->level }} — durée écoulée</p>
                <p class="text-xs text-emerald-600 mt-0.5">Prêt à démarrer <strong>{{ $nextLv->level }}</strong>. Confirmez seulement si les étudiants ont vraiment terminé ce niveau.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('groups.advanceLevel', $group) }}">
            @csrf
            <button type="submit" class="btn-success btn-sm whitespace-nowrap">
                Confirmer → {{ $nextLv->level }}
            </button>
        </form>
    </div>
    @endif

    @php
        $statusColors  = ['future'=>'gray','intro'=>'indigo','active'=>'green','paused'=>'yellow','completed'=>'blue','cancelled'=>'red'];
        $statusLabels  = ['future'=>'Futur','intro'=>'Intro','active'=>'Actif','paused'=>'En pause','completed'=>'Terminé','cancelled'=>'Annulé'];
        $sc            = $statusColors[$group->status] ?? 'gray';
        $langGradients = ['DE'=>'linear-gradient(90deg,#1d4ed8,#3b82f6)','FR'=>'linear-gradient(90deg,#dc2626,#3b82f6)','EN'=>'linear-gradient(90deg,#1d4ed8,#dc2626)','AR'=>'linear-gradient(90deg,#15803d,#dc2626)','ES'=>'linear-gradient(90deg,#ca8a04,#dc2626)','IT'=>'linear-gradient(90deg,#15803d,#dc2626)'];
        $accentGrad    = $langGradients[$group->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)';
        $pct           = $group->planned_threshold > 0 ? min(100, $studentCount / $group->planned_threshold * 100) : 0;
        $fillGrad      = $pct >= 100 ? 'linear-gradient(90deg,#10b981,#059669)' : 'linear-gradient(90deg,#3b82f6,#6366f1)';
        $collectPct    = $financials['expected_month'] > 0
            ? min(100, $financials['collected_month'] / $financials['expected_month'] * 100)
            : 0;
    @endphp

    {{-- ═══════════════════ HERO ═══════════════════ --}}
    <div class="card overflow-hidden">
        <div class="h-1.5 w-full" style="background: {{ $accentGrad }};"></div>
        <div class="p-5">
            <div class="flex items-start gap-4 flex-wrap">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white text-xl font-bold shadow-md flex-shrink-0"
                     style="background: {{ $accentGrad }};">
                    @if($group->type === 'language')
                        {!! \App\Models\Group::langFlag($group->language ?? '') !!}
                    @else
                        💻
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h1 class="text-xl font-bold text-gray-900">{{ $group->code }}</h1>
                        <span class="badge badge-{{ $sc }}">{{ $statusLabels[$group->status] ?? ucfirst($group->status) }}</span>
                        @if($group->level)
                            @php $lc = \App\Models\Group::levelColor($group->level); @endphp
                            <span class="text-xs font-bold text-{{ $lc }}-600 border border-{{ $lc }}-200 bg-{{ $lc }}-50 rounded px-1.5 py-0.5">{{ $group->level }}</span>
                        @endif
                        @if($financials['overdue_count'] > 0)
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded-full px-2 py-0.5">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                {{ $financials['overdue_count'] }} impayé(s)
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500 mt-1">{{ $group->display_title }}</p>
                    <div class="flex items-center gap-4 mt-2 text-xs text-gray-500 flex-wrap">
                        @if($group->teacher)
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <a href="{{ route('teachers.show', $group->teacher) }}" class="hover:text-blue-600 transition-colors">{{ $group->teacher->full_name }}</a>
                            </span>
                        @endif
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                            <span class="{{ $pct >= 100 ? 'text-emerald-600 font-semibold' : '' }}">{{ $studentCount }}</span>
                            <span class="text-gray-400">/ {{ $group->planned_threshold }}</span>
                        </span>
                        @if($group->monthly_price)
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                                {{ number_format($group->monthly_price, 0) }} Dh/mois
                            </span>
                        @endif
                        @if($group->launch_date)
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                Depuis le {{ $group->launch_date->format('d/m/Y') }}
                            </span>
                        @endif
                        @if($nextSession)
                            <span class="flex items-center gap-1.5 text-blue-600 font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Prochain cours : {{ $nextSession->scheduled_at->translatedFormat('D d/m à H\hi') }}
                            </span>
                        @endif
                    </div>
                    <div class="mt-3 w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                        <div class="h-1.5 rounded-full transition-all duration-500" style="width:{{ $pct }}%; background: {{ $fillGrad }};"></div>
                    </div>
                </div>
                <div class="flex gap-2 flex-wrap flex-shrink-0">
                    @if(in_array($group->status, ['future','intro']))
                        <form method="POST" action="{{ route('groups.launch', $group) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn-success btn-sm">Lancer</button>
                        </form>
                    @endif
                    @if($group->next_level_config)
                        <form method="POST" action="{{ route('groups.advanceLevel', $group) }}" class="inline"
                              onsubmit="return confirm('Avancer au niveau {{ $group->next_level_config->level }} ?')">
                            @csrf
                            <button type="submit" class="btn-primary btn-sm">⏭ Niveau suivant</button>
                        </form>
                    @endif
                    <a href="{{ route('students.create') }}?group_id={{ $group->id }}" class="btn-success btn-sm">+ Étudiant</a>
                    <a href="{{ route('groups.scheduleBuilder', $group) }}" class="btn-secondary btn-sm">Horaire</a>
                    <a href="{{ route('groups.sessions', $group) }}" class="btn-secondary btn-sm">Séances</a>
                    <a href="{{ route('groups.edit', $group) }}" class="btn-secondary btn-sm">Modifier</a>
                    <a href="{{ route('groups.index') }}" class="btn-secondary btn-sm">← Retour</a>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════ STATS STRIP ═══════════════════ --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @php
            $statsCards = [
                ['l'=>'Actifs',          'v'=>$studentCount,                              'c'=>'text-emerald-600', 'bg'=>'bg-emerald-50',  'border'=>'border-emerald-100'],
                ['l'=>'En pause',         'v'=>$pausedStudents->count(),                   'c'=>'text-amber-500',   'bg'=>'bg-amber-50',    'border'=>'border-amber-100'],
                ['l'=>'Abandonnés',       'v'=>$droppedStudents->count(),                  'c'=>'text-gray-500',    'bg'=>'bg-gray-50',     'border'=>'border-gray-100'],
                ['l'=>'Collecté ce mois', 'v'=>number_format($financials['collected_month'],0).' Dh',
                                                                                           'c'=>'text-blue-600',   'bg'=>'bg-blue-50',     'border'=>'border-blue-100'],
                ['l'=>'Impayés',          'v'=>$financials['overdue_count'] > 0 ? number_format($financials['overdue_amount'],0).' Dh' : '—',
                                                                                           'c'=>$financials['overdue_count']>0?'text-red-600':'text-gray-400',
                                                                                                                    'bg'=>$financials['overdue_count']>0?'bg-red-50':'bg-gray-50',
                                                                                                                                            'border'=>$financials['overdue_count']>0?'border-red-100':'border-gray-100'],
                ['l'=>'Séances tenues',   'v'=>$sessionStats['conducted'],                'c'=>'text-purple-600',  'bg'=>'bg-purple-50',   'border'=>'border-purple-100'],
            ];
        @endphp
        @foreach($statsCards as $s)
            <div class="rounded-xl border {{ $s['border'] }} {{ $s['bg'] }} px-4 py-3">
                <div class="text-lg font-bold {{ $s['c'] }}">{{ $s['v'] }}</div>
                <div class="text-[11px] text-gray-500 mt-0.5 leading-tight">{{ $s['l'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══════════════════ LEVEL TIMELINE ═══════════════════ --}}
    @if($group->levelConfigs->count() > 0)
    @php
        $today        = \Carbon\Carbon::today();
        $lvPalette    = [
            'A1' => ['#3b82f6','#bfdbfe'], 'A2' => ['#8b5cf6','#ddd6fe'],
            'B1' => ['#10b981','#a7f3d0'], 'B2' => ['#f59e0b','#fde68a'],
            'C1' => ['#ef4444','#fecaca'], 'C2' => ['#06b6d4','#a5f3fc'],
        ];
        $lvDefault    = ['#6366f1','#c7d2fe'];

        // Build ordered gantt data using REAL started_at / completed_at when set
        $ganttLevels = $orderedLevels; // already computed in controller
        $firstLv     = $ganttLevels->first();

        // Use exact start date — no startOfMonth() rounding
        $ganttStart  = ($firstLv->started_at ?? $group->launch_date ?? $today)->copy();
        $cursor      = $ganttStart->copy();
        $ganttData   = [];

        foreach ($ganttLevels as $lv) {
            $lvDelayDays = (int)($lv->delay_days ?? 0);
            $stats       = $levelSessionStats[$lv->id] ?? ['progress_pct' => 0, 'conducted' => 0, 'skipped' => 0, 'total' => 0];

            // Bar START: real started_at if set, else cursor
            $lvStart   = $lv->started_at ? $lv->started_at->copy() : $cursor->copy();
            $lvPlanEnd = $lvStart->copy()->addMonths($lv->months);

            // Effective end: completed_at (actual) OR planned + delay days
            $lvEffEnd  = $lv->completed_at
                ? $lv->completed_at->copy()
                : ($lvDelayDays > 0 ? $lvPlanEnd->copy()->addDays($lvDelayDays) : $lvPlanEnd->copy());

            $ganttData[] = [
                'obj'          => $lv,
                'level'        => $lv->level,
                'status'       => $lv->status,
                'months'       => $lv->months,
                'delay_days'   => $lvDelayDays,
                'delay_label'  => $lv->delay_label,   // e.g. "3 sem." "21 j" "1 mois"
                'delay_note'   => $lv->delay_note,
                'price'        => $lv->monthly_price,
                'start'        => $lvStart,
                'end'          => $lvEffEnd,
                'plan_end'     => $lvPlanEnd,
                'started_at'   => $lv->started_at,
                'completed_at' => $lv->completed_at,
                'sess_conducted' => $stats['conducted'],
                'sess_skipped'   => $stats['skipped'],
                'sess_total'     => $stats['total'],
                'sess_progress'  => $stats['progress_pct'],
            ];

            $cursor = $lvEffEnd->copy();
        }

        $ganttEnd  = $cursor->copy();
        $totalDays = max(1, $ganttStart->diffInDays($ganttEnd));
        $todayPct  = min(100, max(0, $ganttStart->diffInDays($today) / $totalDays * 100));
        $showToday = $today->between($ganttStart, $ganttEnd);

        // Compute bar positioning
        foreach ($ganttData as &$gd) {
            $gd['leftPct']  = $ganttStart->diffInDays($gd['start'])     / $totalDays * 100;
            $gd['widthPct'] = $gd['start']->diffInDays($gd['plan_end']) / $totalDays * 100;

            // Delay bar: show for all statuses when delay_days is declared
            $gd['delayWidthPct'] = $gd['delay_days'] > 0
                ? $gd['delay_days'] / $totalDays * 100
                : 0;

            // Progress: session-based for active levels, calendar fallback if no sessions recorded
            if ($gd['status'] === 'active') {
                $gd['progressPct'] = $gd['sess_total'] > 0
                    ? $gd['sess_progress']      // session-based (accurate)
                    : min(100, round(            // calendar-based fallback
                        max(0, $gd['start']->diffInDays($today)) /
                        max(1, $gd['start']->diffInDays($gd['end'])) * 100
                      ));
            } else {
                $gd['progressPct'] = $gd['status'] === 'completed' ? 100 : 0;
            }
        }
        unset($gd);

        // Month tick marks
        $monthTicks = [];
        $mc = $ganttStart->copy()->startOfMonth();
        while ($mc->lte($ganttEnd)) {
            $pct = $ganttStart->diffInDays($mc) / $totalDays * 100;
            if ($pct >= 0 && $pct <= 100) {
                $monthTicks[] = ['label' => $mc->translatedFormat('M y'), 'pct' => round($pct, 2)];
            }
            $mc->addMonth();
        }

        $cur = $group->current_level_config;
    @endphp

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="font-semibold text-sm">Parcours du groupe</h3>
                @if($cur)
                    @php
                        $daysLeft  = $cur->expected_end_date ? $today->diffInDays($cur->expected_end_date, false) : null;
                        $lvOverdue = $daysLeft !== null && $daysLeft < 0;
                    @endphp
                    <p class="text-xs text-gray-400 mt-0.5">
                        Niveau actuel : <strong class="text-gray-700">{{ $cur->level }}</strong>
                        @if($cur->started_at) · depuis le {{ $cur->started_at->format('d/m/Y') }} @endif
                        @if($daysLeft !== null)
                            · <span class="{{ $lvOverdue ? 'text-red-500 font-semibold' : 'text-gray-500' }}">
                                @if($lvOverdue) {{ abs($daysLeft) }}j de retard
                                @else {{ $daysLeft }}j restants
                                @endif
                              </span>
                        @endif
                    </p>
                @endif
            </div>
            <div class="flex items-center gap-2">
                @if($lvOverdue ?? false)
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 bg-red-50 border border-red-200 px-2.5 py-1 rounded-full">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Avancement recommandé
                    </span>
                @endif
                @if($group->next_level_config)
                    <form method="POST" action="{{ route('groups.advanceLevel', $group) }}" class="inline"
                          onsubmit="return confirm('Avancer au niveau {{ $group->next_level_config->level }} ?')">
                        @csrf
                        <button type="submit" class="btn-primary btn-xs">⏭ Niveau suivant</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="px-5 pb-6">

            {{-- Month labels --}}
            <div class="relative h-5 mb-2 select-none">
                @foreach($monthTicks as $tick)
                    <span class="absolute text-[10px] text-gray-400 -translate-x-1/2 whitespace-nowrap"
                          style="left:{{ $tick['pct'] }}%">{{ $tick['label'] }}</span>
                @endforeach
            </div>

            {{-- Gantt chart --}}
            <div class="relative" style="height: {{ count($ganttData) * 52 + 24 }}px;">

                {{-- Vertical month grid lines --}}
                @foreach($monthTicks as $tick)
                    <div class="absolute top-0 bottom-0 w-px bg-gray-100 pointer-events-none"
                         style="left:{{ $tick['pct'] }}%"></div>
                @endforeach

                {{-- Bars --}}
                @foreach($ganttData as $i => $gd)
                    @php
                        [$barColor, $fillColor] = $lvPalette[$gd['level']] ?? $lvDefault;
                        $top = $i * 52;
                    @endphp
                    {{-- Main bar (planned duration) --}}
                    <div class="absolute"
                         style="left:{{ $gd['leftPct'] }}%; width:calc({{ $gd['widthPct'] }}% - 2px); top:{{ $top }}px; height:38px;">
                        <div class="absolute inset-0 rounded-l-lg {{ $gd['delay_days'] > 0 ? '' : 'rounded-r-lg' }} overflow-hidden">
                            @if($gd['status'] === 'pending')
                                <div class="absolute inset-0 border-2 border-dashed bg-gray-50" style="border-color:{{ $barColor }}40;"></div>
                                <div class="absolute inset-0 flex items-center px-3 gap-1.5">
                                    <span class="text-xs font-bold" style="color:{{ $barColor }}80;">{{ $gd['level'] }}</span>
                                    <span class="text-[10px] text-gray-300">{{ $gd['months'] }}m</span>
                                </div>
                            @else
                                <div class="absolute inset-0" style="background:{{ $fillColor }};"></div>
                                <div class="absolute inset-y-0 left-0 transition-all duration-700"
                                     style="width:{{ $gd['progressPct'] }}%; background:{{ $barColor }};"></div>
                                <div class="absolute inset-0 flex items-center justify-between px-3">
                                    <div class="flex items-center gap-1.5">
                                        @if($gd['status'] === 'completed')
                                            <svg class="w-3.5 h-3.5 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <span class="w-2 h-2 rounded-full bg-white opacity-80 flex-shrink-0 animate-pulse"></span>
                                        @endif
                                        <span class="text-sm font-bold text-white drop-shadow-sm">{{ $gd['level'] }}</span>
                                        <span class="text-[11px] text-white/70 hidden sm:inline">{{ $gd['months'] }}m</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        @if($gd['status'] === 'active' && $gd['progressPct'] >= 8)
                                            <span class="text-xs font-bold text-white/90">{{ $gd['progressPct'] }}%</span>
                                        @endif
                                        @if($gd['sess_total'] > 0)
                                            <span class="text-[10px] text-white/70 hidden sm:inline">
                                                {{ $gd['sess_conducted'] }}/{{ $gd['sess_total'] }}
                                                @if($gd['sess_skipped'] > 0)
                                                    <span class="text-amber-300">({{ $gd['sess_skipped'] }}✗)</span>
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Delay extension (amber hatched bar + dotted boundary line) — active/pending only --}}
                    @if($gd['delayWidthPct'] > 0)
                        @php $delayLeft = $gd['leftPct'] + $gd['widthPct']; @endphp

                        {{-- Dotted vertical line at original planned end --}}
                        <div class="absolute pointer-events-none"
                             style="left:{{ $delayLeft }}%; top:{{ $top - 4 }}px; height:50px; width:2px;
                                    border-left: 2px dashed #f59e0b; opacity:0.8;"></div>

                        {{-- Amber hatched extension --}}
                        <div class="absolute rounded-r-lg overflow-hidden group/delay cursor-pointer"
                             style="left:calc({{ $delayLeft }}% + 2px); width:{{ $gd['delayWidthPct'] }}%; top:{{ $top }}px; height:38px;"
                             title="+{{ $gd['delay_label'] }}{{ $gd['delay_note'] ? ' — '.$gd['delay_note'] : '' }}">
                            <div class="absolute inset-0"
                                 style="background: repeating-linear-gradient(45deg,#fef3c7,#fef3c7 6px,#fbbf24 6px,#fbbf24 12px);"></div>
                            <div class="absolute inset-0 flex items-center justify-center gap-1">
                                <span class="text-[10px] font-bold text-amber-900/90 drop-shadow-sm whitespace-nowrap">
                                    +{{ $gd['delay_label'] }}
                                </span>
                            </div>
                            {{-- Hover tooltip with reason --}}
                            @if($gd['delay_note'])
                                <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/delay:flex z-30
                                            bg-amber-900 text-white text-[10px] rounded-lg px-3 py-1.5 whitespace-nowrap shadow-xl items-center gap-1.5">
                                    <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ $gd['delay_note'] }}
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Date labels below bar --}}
                    <div class="absolute text-[10px] leading-tight"
                         style="left:{{ $gd['leftPct'] }}%; top:{{ $top + 41 }}px; color:#9ca3af;">
                        {{ $gd['start']->format('d/m/y') }}
                        @if($gd['status'] === 'completed' && $gd['completed_at'])
                            <span style="color:#10b981;"> → {{ $gd['completed_at']->format('d/m/y') }} ✓</span>
                            @if($gd['delay_days'] > 0)
                                <span style="color:#f59e0b;"> (+{{ $gd['delay_label'] }})</span>
                            @endif
                        @elseif($gd['status'] === 'active')
                            <span style="color:{{ $barColor }};"> → {{ $gd['end']->format('d/m/y') }}{{ $gd['delay_days'] > 0 ? ' (+'.$gd['delay_label'].')' : '' }}</span>
                        @endif
                    </div>
                @endforeach

                {{-- Today line --}}
                @if($showToday)
                    <div class="absolute top-0 z-20 pointer-events-none"
                         style="left:{{ $todayPct }}%; bottom:-20px;">
                        <div class="absolute inset-x-0 top-0 bottom-5 w-0.5 -translate-x-1/2 bg-red-400"></div>
                        <div class="absolute bottom-5 left-1/2 -translate-x-1/2 w-2 h-2 rounded-full bg-red-500"></div>
                        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 text-[10px] font-semibold text-red-500 whitespace-nowrap">Auj.</div>
                    </div>
                @endif
            </div>

            {{-- Legend / summary --}}
            <div class="mt-8 pt-4 border-t border-gray-100 flex flex-wrap gap-x-6 gap-y-2">
                @foreach($ganttData as $gd)
                    @php [$barColor] = $lvPalette[$gd['level']] ?? $lvDefault; @endphp
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-3 h-3 rounded flex-shrink-0" style="background:{{ $barColor }};"></span>
                        <span class="font-semibold text-gray-700">{{ $gd['level'] }}</span>
                        <span class="text-gray-400">
                            @if($gd['status'] === 'completed')
                                ✓ Complété {{ $gd['completed_at'] ? '('.$gd['completed_at']->format('m/Y').')' : '' }}
                            @elseif($gd['status'] === 'active')
                                ► En cours · {{ $gd['progressPct'] }}%
                            @else
                                ○ À venir · {{ $gd['start']->format('M Y') }}
                            @endif
                        </span>
                        <span class="text-gray-300">·</span>
                        <span class="text-gray-400">{{ number_format($gd['price'], 0) }} Dh/m</span>
                    </div>
                @endforeach
                {{-- Delay legend --}}
                @php $totalDelayDays = $group->levelConfigs->sum('delay_days'); @endphp
                @if($totalDelayDays > 0)
                    <div class="flex items-center gap-1.5 text-xs text-amber-700 bg-amber-50 rounded px-2 py-1 border border-amber-200">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Décalage total : <strong>+{{ $totalDelayDays }} jours</strong></span>
                    </div>
                @endif
                <div class="flex items-center gap-2 text-xs text-gray-400 ml-auto">
                    <span>Total : <strong class="text-gray-700">{{ $group->levelConfigs->sum('months') }} mois</strong></span>
                    <span>·</span>
                    <span>{{ $group->levelConfigs->where('status','completed')->count() }}/{{ $group->levelConfigs->count() }} niveaux complétés</span>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════ SESSION DEBT TRACKER ═══════════════════ --}}
    @php
        $debtLevels = $orderedLevels->filter(fn($lv) =>
            isset($levelSessionStats[$lv->id]) &&
            count($levelSessionStats[$lv->id]['skipped_unrecovered']) > 0
        )->values();
    @endphp
    @if($debtLevels->count() > 0)
    <div class="card border-l-4 border-amber-400">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-amber-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-sm text-amber-800">Séances à récupérer</h3>
                    <p class="text-xs text-amber-600 mt-0.5">Séances sautées non encore compensées</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-2xl font-bold text-amber-600">{{ $totalDebt }}</span>
                <span class="text-xs text-amber-500">séance(s)</span>
            </div>
        </div>
        <div class="divide-y divide-amber-50">
            @foreach($debtLevels as $lv)
                @php $debt = $levelSessionStats[$lv->id]; @endphp
                <div x-data="{ open: false }" class="px-5 py-3">
                    <div class="flex items-center gap-3 cursor-pointer" @click="open = !open">
                        {{-- Level badge --}}
                        @php [$lc] = $lvPalette[$lv->level] ?? ['#6366f1']; @endphp
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                              style="background:{{ $lc }}">{{ $lv->level }}</span>
                        {{-- Summary --}}
                        <div class="flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-semibold text-gray-800">
                                    {{ count($debt['skipped_unrecovered']) }} séance(s) manquée(s)
                                </span>
                                <span class="text-xs text-gray-400">
                                    {{ $debt['conducted'] }}/{{ $debt['total'] }} conduites · {{ $debt['progress_pct'] }}%
                                </span>
                            </div>
                            {{-- Mini progress bar --}}
                            <div class="mt-1.5 h-1.5 bg-amber-100 rounded-full overflow-hidden w-48">
                                <div class="h-1.5 rounded-full" style="width:{{ $debt['progress_pct'] }}%; background:{{ $lc }};"></div>
                            </div>
                        </div>
                        {{-- Expand toggle --}}
                        <svg class="w-4 h-4 text-amber-400 transition-transform" :class="open && 'rotate-180'"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    {{-- Expanded: list of missed sessions --}}
                    <div x-show="open" x-transition class="mt-3 ml-11 space-y-1.5">
                        <p class="text-[10px] text-amber-700 font-semibold uppercase tracking-wide mb-2">Séances manquées non récupérées</p>
                        @foreach($debt['skipped_unrecovered'] as $ms)
                            <div class="flex items-center justify-between bg-amber-50 rounded-lg px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                                    <span class="text-xs font-medium text-gray-700">
                                        {{ $ms->scheduled_at->format('l d/m/Y à H\hi') }}
                                    </span>
                                    @if($ms->topic)
                                        <span class="text-xs text-gray-400">— {{ $ms->topic }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('sessions.show', $ms) }}"
                                   class="text-[10px] text-blue-500 hover:text-blue-700 hover:underline">
                                    Voir →
                                </a>
                            </div>
                        @endforeach
                        {{-- Schedule recovery note --}}
                        <p class="text-[10px] text-amber-600 mt-2 italic">
                            Pour programmer la récupération : ouvrir la séance → "Ajouter séance de compensation"
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Footer note --}}
        <div class="px-5 py-3 bg-amber-50/50 border-t border-amber-100 text-xs text-amber-700 flex items-start gap-2">
            <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Ces séances seront à ajouter en fin de parcours. Le % d'avancement affiché sur la timeline reflète les séances réellement conduites, pas le temps écoulé.</span>
        </div>
    </div>
    @endif

    {{-- ═══════════════════ LEVEL CONFIG MANAGEMENT ═══════════════════ --}}
    @php
        $levelPresets = [
            'A1' => ['months' => 3, 'price' => 600],
            'A2' => ['months' => 2, 'price' => 600],
            'B1' => ['months' => 2, 'price' => 600],
            'B2' => ['months' => 2, 'price' => 600],
            'C1' => ['months' => 2, 'price' => 600],
            'C2' => ['months' => 2, 'price' => 600],
        ];
    @endphp

    <div class="card" x-data="{
        addOpen: false,
        lvl: '',
        months: '',
        price: '',
        presets: @js($levelPresets),
        onLevelChange() {
            const p = this.presets[this.lvl.toUpperCase()];
            if (p) { this.months = p.months; this.price = p.price; }
        }
    }">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-indigo-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Niveaux du parcours</h3>
            </div>
            <div class="flex items-center gap-2">
                @if($group->levelConfigs->count() === 0)
                    <form method="POST" action="{{ route('groups.levels.defaults', $group) }}">
                        @csrf
                        <button type="submit" class="btn-secondary btn-xs">⚡ Charger les défauts (A1→C2)</button>
                    </form>
                @endif
                <button @click="addOpen = !addOpen" class="btn-primary btn-xs">+ Ajouter</button>
            </div>
        </div>

        {{-- Add form --}}
        <div x-show="addOpen" x-transition class="px-5 pb-5 border-b border-gray-100 bg-indigo-50/30">
            <p class="text-xs text-gray-400 mb-3 pt-1">Les valeurs sont pré-remplies selon le niveau sélectionné — modifiez-les si besoin.</p>
            <form method="POST" action="{{ route('groups.levels.store', $group) }}"
                  class="grid grid-cols-2 sm:grid-cols-6 gap-3 items-end">
                @csrf
                <div class="form-group mb-0">
                    <label class="form-label">Niveau</label>
                    <select name="level" class="form-select" x-model="lvl" @change="onLevelChange()" required>
                        <option value="">— choisir —</option>
                        @foreach($levelPresets as $lname => $lp)
                            <option value="{{ $lname }}">{{ $lname }}</option>
                        @endforeach
                        <option value="custom">Autre…</option>
                    </select>
                </div>
                {{-- Custom level input shown only when "Autre" selected --}}
                <div class="form-group mb-0" x-show="lvl === 'custom'" x-transition>
                    <label class="form-label">Nom</label>
                    <input type="text" name="level_custom" class="form-input uppercase" placeholder="ex: A1.2" maxlength="10">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Durée (mois)</label>
                    <input type="number" name="months" class="form-input" x-model="months" min="1" max="36" required>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Prix/mois (Dh)</label>
                    <input type="number" name="monthly_price" class="form-input" x-model="price" min="0" step="0.01" required>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Date début</label>
                    <input type="date" name="started_at" class="form-input">
                </div>
                <div class="flex gap-2 items-end">
                    <button type="submit" class="btn-success btn-sm flex-1">Ajouter</button>
                    <button type="button" @click="addOpen = false" class="btn-secondary btn-sm">✕</button>
                </div>
            </form>
        </div>

        {{-- Existing levels --}}
        @if($group->levelConfigs->count() > 0)
            {{-- Legend --}}
            <div class="px-5 pt-1 pb-2 flex flex-wrap gap-4 text-[10px] text-gray-400 border-b border-gray-50">
                <span>Cliquez n'importe quel champ pour l'éditer • Le bouton <strong>Enregistrer</strong> apparaît dès qu'un champ change</span>
                <span class="ml-auto">Statut = automatique selon dates de début/fin</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-100 text-gray-400 font-semibold">
                            <th class="px-3 py-2 text-left w-16">Niv.</th>
                            <th class="px-3 py-2 text-left w-24">Statut</th>
                            <th class="px-3 py-2 text-left w-20">Durée</th>
                            <th class="px-3 py-2 text-left w-28">Décalage</th>
                            <th class="px-3 py-2 text-left w-24">€/mois</th>
                            <th class="px-3 py-2 text-left w-24">Pack Dh</th>
                            <th class="px-3 py-2 text-left w-32">Début</th>
                            <th class="px-3 py-2 text-left w-32">Fin réelle</th>
                            <th class="px-3 py-2 text-right w-28"></th>
                            <th class="w-8"></th>
                            <th class="w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($group->levelConfigs->sortBy('order') as $lv)
                            @php
                                $lvStatus = $lv->status;
                                $lvBadge  = match($lvStatus) {
                                    'completed' => ['green',  '✓ Complété'],
                                    'active'    => ['blue',   '► En cours'],
                                    default     => ['gray',   '○ À venir'],
                                };
                                $isOverdue = $lvStatus === 'active'
                                    && $lv->started_at
                                    && now()->gt($lv->started_at->copy()->addMonths($lv->months))
                                    && ($lv->delay_days ?? 0) === 0;
                                // Base end = started_at + months (before delay), for JS date preview
                                $lvBaseEnd = $lv->started_at
                                    ? $lv->started_at->copy()->addMonths($lv->months)->format('Y-m-d')
                                    : '';
                                // Next level in sorted order (for "next starts on" preview)
                                $nextLvCfg = $group->levelConfigs->sortBy('order')->values()->get($loop->index + 1);
                            @endphp
                            <tr x-data="{
                                    dirty: false,
                                    delayOpen: false,
                                    status: '{{ $lvStatus }}',
                                    startedAt: '{{ $lv->started_at?->format('Y-m-d') ?? '' }}',
                                    completedAt: '{{ $lv->completed_at?->format('Y-m-d') ?? '' }}',
                                    today: '{{ now()->format('Y-m-d') }}',
                                    applyStatus(val) {
                                        this.status = val;
                                        if (val === 'active' && !this.startedAt) {
                                            this.startedAt = this.today;
                                            this.$refs.startedAt.value = this.today;
                                        }
                                        if (val === 'completed') {
                                            if (!this.startedAt) {
                                                this.startedAt = this.today;
                                                this.$refs.startedAt.value = this.today;
                                            }
                                            if (!this.completedAt) {
                                                this.completedAt = this.today;
                                                this.$refs.completedAt.value = this.today;
                                            }
                                        }
                                        if (val === 'pending') {
                                            this.startedAt = '';
                                            this.completedAt = '';
                                            this.$refs.startedAt.value = '';
                                            this.$refs.completedAt.value = '';
                                        }
                                        this.dirty = true;
                                    }
                                }"
                                class="group/row hover:bg-indigo-50/20 transition-colors"
                                :class="{ 'bg-amber-50/30': '{{ $isOverdue ? 'true' : 'false' }}' === 'true' }">

                                <form method="POST" action="{{ route('groups.levels.update', [$group, $lv]) }}" class="contents">
                                    @csrf @method('PUT')

                                    {{-- Niveau --}}
                                    <td class="px-3 py-2.5">
                                        <input type="text" name="level" value="{{ $lv->level }}"
                                               @input="dirty = true"
                                               class="w-12 border border-transparent hover:border-gray-200 focus:border-indigo-400 rounded px-1.5 py-0.5 font-bold text-gray-800 uppercase bg-transparent focus:bg-white transition-all outline-none"
                                               maxlength="10" required>
                                    </td>

                                    {{-- Statut (dropdown → met à jour les dates) --}}
                                    <td class="px-3 py-2.5">
                                        <select @change="applyStatus($event.target.value)"
                                                class="border rounded px-1.5 py-0.5 text-xs bg-transparent cursor-pointer transition-all outline-none
                                                    {{ $lvStatus === 'completed' ? 'border-emerald-300 text-emerald-700 bg-emerald-50' : ($lvStatus === 'active' ? 'border-blue-300 text-blue-700 bg-blue-50' : 'border-gray-200 text-gray-500') }}">
                                            <option value="pending"   @selected($lvStatus === 'pending')>○ À venir</option>
                                            <option value="active"    @selected($lvStatus === 'active')>► En cours</option>
                                            <option value="completed" @selected($lvStatus === 'completed')>✓ Complété</option>
                                        </select>
                                        @if($isOverdue)
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-0.5 text-[9px] bg-amber-100 text-amber-700 rounded px-1 py-0.5 font-semibold">
                                                    ⚠ En retard
                                                </span>
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Durée --}}
                                    <td class="px-3 py-2.5">
                                        <div class="flex items-center gap-1">
                                            <input type="number" name="months" value="{{ $lv->months }}"
                                                   @input="dirty = true"
                                                   class="w-12 border border-transparent hover:border-gray-200 focus:border-indigo-400 rounded px-1.5 py-0.5 bg-transparent focus:bg-white transition-all outline-none"
                                                   min="1" max="36" required>
                                            <span class="text-gray-400">m</span>
                                        </div>
                                    </td>

                                    {{-- Décalage --}}
                                    <td class="px-3 py-2.5">
                                        {{-- x-effect keeps the hidden delay_days input in sync with the computed days value --}}
                                        <div class="relative"
                                             x-data="{
                                                unit: 'jours',
                                                qty: {{ $lv->delay_days ?? 0 }},
                                                baseEnd: '{{ $lvBaseEnd }}',
                                                get days() {
                                                    if (this.unit === 'mois')     return Math.round(this.qty * 30);
                                                    if (this.unit === 'semaines') return Math.round(this.qty * 7);
                                                    return Math.round(this.qty);
                                                },
                                                get label() {
                                                    const d = this.days;
                                                    if (!d) return null;
                                                    if (d % 30 === 0) return '+' + (d/30) + ' mois';
                                                    if (d % 7  === 0) return '+' + (d/7)  + ' sem.';
                                                    return '+' + d + ' j';
                                                },
                                                get expectedEnd() {
                                                    const base = this.baseEnd || $parent.startedAt;
                                                    if (!base) return null;
                                                    const d = new Date(base + 'T00:00:00');
                                                    d.setDate(d.getDate() + this.days);
                                                    return d;
                                                },
                                                get expectedEndStr() {
                                                    const d = this.expectedEnd;
                                                    if (!d) return null;
                                                    return ('0'+d.getDate()).slice(-2)+'/'+('0'+(d.getMonth()+1)).slice(-2)+'/'+d.getFullYear();
                                                }
                                             }"
                                             x-effect="$refs.dd.value = days">

                                            {{-- Hidden input — value kept in sync by x-effect above --}}
                                            <input type="hidden" name="delay_days" x-ref="dd" value="{{ $lv->delay_days ?? 0 }}">

                                            {{-- Badge trigger --}}
                                            <button type="button"
                                                    @click="delayOpen = !delayOpen"
                                                    class="flex items-center gap-1 rounded px-2 py-0.5 text-[11px] font-medium transition-all"
                                                    :class="days > 0
                                                        ? 'bg-amber-100 text-amber-700 border border-amber-200 hover:bg-amber-200'
                                                        : 'bg-gray-100 text-gray-400 border border-gray-200 hover:bg-gray-200'">
                                                <span x-show="days > 0" x-text="label"></span>
                                                <span x-show="!days">+ Délai</span>
                                                @if($lv->delay_note)
                                                    <span class="font-normal opacity-70 hidden sm:inline"> — {{ Str::limit($lv->delay_note, 12) }}</span>
                                                @endif
                                            </button>

                                            {{-- Popover --}}
                                            <div x-show="delayOpen" x-transition @click.outside="delayOpen = false"
                                                 class="absolute z-30 top-full left-0 mt-1 w-72 bg-white rounded-xl shadow-xl border border-gray-100 p-4 space-y-3">
                                                <p class="text-[10px] text-gray-400 font-semibold uppercase tracking-wide">Déclarer un décalage</p>

                                                {{-- Amount + unit toggle --}}
                                                <div class="flex items-center gap-2">
                                                    <input type="number"
                                                           x-model.number="qty"
                                                           @input="dirty = true"
                                                           min="0" max="365"
                                                           class="w-20 border border-gray-200 rounded-lg px-2 py-1.5 text-sm font-semibold text-center outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-200">
                                                    <div class="flex rounded-lg border border-gray-200 overflow-hidden text-xs">
                                                        <button type="button" @click="unit = 'jours'"
                                                                :class="unit==='jours' ? 'bg-amber-500 text-white' : 'bg-white text-gray-500 hover:bg-gray-50'"
                                                                class="px-2.5 py-1.5 transition-colors font-medium">j</button>
                                                        <button type="button" @click="unit = 'semaines'"
                                                                :class="unit==='semaines' ? 'bg-amber-500 text-white' : 'bg-white text-gray-500 hover:bg-gray-50'"
                                                                class="px-2.5 py-1.5 border-x border-gray-200 transition-colors font-medium">sem.</button>
                                                        <button type="button" @click="unit = 'mois'"
                                                                :class="unit==='mois' ? 'bg-amber-500 text-white' : 'bg-white text-gray-500 hover:bg-gray-50'"
                                                                class="px-2.5 py-1.5 transition-colors font-medium">mois</button>
                                                    </div>
                                                    <span class="text-xs text-amber-600 font-semibold" x-text="label ? '= ' + label : ''"></span>
                                                </div>

                                                {{-- Presets --}}
                                                <div class="flex flex-wrap gap-1.5">
                                                    <span class="text-[10px] text-gray-400 w-full">Raccourcis :</span>
                                                    @foreach([['1 sem.','7','semaines','1'],['2 sem.','14','semaines','2'],['3 sem.','21','semaines','3'],['1 mois','30','mois','1'],['6 sem.','42','semaines','6'],['2 mois','60','mois','2']] as [$pl,$pd,$pu,$pq])
                                                        <button type="button"
                                                                @click="unit = '{{ $pu }}'; qty = {{ $pq }}; dirty = true"
                                                                :class="days === {{ $pd }} ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100'"
                                                                class="text-[10px] border rounded px-2 py-0.5 transition-colors font-medium">
                                                            {{ $pl }}
                                                        </button>
                                                    @endforeach
                                                </div>

                                                {{-- Date preview --}}
                                                @if($lvBaseEnd || $nextLvCfg)
                                                <div class="border-t border-amber-100 pt-2.5 space-y-1.5">
                                                    <p class="text-[9px] text-amber-500 uppercase tracking-wider font-semibold">Dates calculées</p>
                                                    <div class="grid grid-cols-{{ $nextLvCfg ? '2' : '1' }} gap-2">
                                                        @if($lvBaseEnd)
                                                        <div class="text-center bg-amber-50 rounded-lg py-2 px-1.5 border border-amber-100">
                                                            <p class="text-[9px] text-amber-500 leading-none">Fin — {{ $lv->level }}</p>
                                                            <p class="text-xs font-bold text-amber-800 mt-1 tabular-nums"
                                                               x-text="expectedEndStr || '—'">—</p>
                                                        </div>
                                                        @endif
                                                        @if($nextLvCfg)
                                                        <div class="text-center bg-blue-50 rounded-lg py-2 px-1.5 border border-blue-100">
                                                            <p class="text-[9px] text-blue-500 leading-none">Début — {{ $nextLvCfg->level }}</p>
                                                            <p class="text-xs font-bold text-blue-800 mt-1 tabular-nums"
                                                               x-text="expectedEndStr || '—'">—</p>
                                                        </div>
                                                        @endif
                                                    </div>
                                                </div>
                                                @endif

                                                {{-- Reason --}}
                                                <div>
                                                    <label class="text-xs text-gray-500 block mb-1">Raison (optionnel)</label>
                                                    <input type="text" name="delay_note"
                                                           value="{{ $lv->delay_note }}"
                                                           @input="dirty = true"
                                                           placeholder="ex: Ramadan, vacances, révisions…"
                                                           class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs outline-none focus:border-amber-400">
                                                </div>

                                                <div class="flex gap-2 pt-1 border-t border-gray-100">
                                                    <button type="submit" @click="delayOpen = false; dirty = false"
                                                            class="flex-1 bg-amber-500 hover:bg-amber-600 text-white text-xs rounded-lg px-3 py-1.5 font-medium transition-colors">
                                                        Enregistrer
                                                    </button>
                                                    <button type="button" @click="qty = 0; unit = 'jours'; delayOpen = false; dirty = true"
                                                            class="text-xs text-gray-400 hover:text-red-500 px-2 transition-colors">
                                                        Effacer
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Prix/mois --}}
                                    <td class="px-3 py-2.5">
                                        <div class="flex items-center gap-0.5">
                                            <input type="number" name="monthly_price" value="{{ intval($lv->monthly_price) }}"
                                                   @input="dirty = true"
                                                   class="w-16 border border-transparent hover:border-gray-200 focus:border-indigo-400 rounded px-1.5 py-0.5 bg-transparent focus:bg-white transition-all outline-none"
                                                   min="0" step="1" required>
                                            <span class="text-gray-400">Dh</span>
                                        </div>
                                    </td>

                                    {{-- Pack --}}
                                    <td class="px-3 py-2.5">
                                        <div class="flex items-center gap-0.5">
                                            <input type="number" name="pack_price" value="{{ $lv->pack_price ? intval($lv->pack_price) : '' }}"
                                                   @input="dirty = true"
                                                   placeholder="—"
                                                   class="w-16 border border-transparent hover:border-gray-200 focus:border-indigo-400 rounded px-1.5 py-0.5 bg-transparent focus:bg-white transition-all outline-none text-gray-500"
                                                   min="0" step="1">
                                            <span class="text-gray-400">Dh</span>
                                        </div>
                                    </td>

                                    {{-- Début --}}
                                    <td class="px-3 py-2.5">
                                        <input type="date" name="started_at" x-ref="startedAt"
                                               value="{{ $lv->started_at?->format('Y-m-d') }}"
                                               @input="startedAt = $event.target.value; dirty = true"
                                               class="border border-transparent hover:border-gray-200 focus:border-indigo-400 rounded px-1.5 py-0.5 bg-transparent focus:bg-white transition-all outline-none text-gray-600 text-xs">
                                    </td>

                                    {{-- Fin réelle --}}
                                    <td class="px-3 py-2.5">
                                        <input type="date" name="completed_at" x-ref="completedAt"
                                               value="{{ $lv->completed_at?->format('Y-m-d') }}"
                                               @input="completedAt = $event.target.value; dirty = true"
                                               class="border border-transparent hover:border-gray-200 focus:border-indigo-400 rounded px-1.5 py-0.5 bg-transparent focus:bg-white transition-all outline-none text-emerald-600 text-xs">
                                    </td>

                                    {{-- Enregistrer --}}
                                    <td class="px-3 py-2.5 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <span x-show="!dirty" class="text-[10px] text-gray-300 group-hover/row:text-gray-400 transition-colors select-none italic">
                                                cliquez pour éditer
                                            </span>
                                            <button type="submit" x-show="dirty" x-transition
                                                    @click="dirty = false"
                                                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs rounded-lg px-3 py-1 font-medium transition-colors shadow-sm">
                                                Enregistrer
                                            </button>
                                        </div>
                                    </td>
                                </form>

                                {{-- Définir comme niveau actuel --}}
                                <td class="px-2 py-2.5">
                                    <form method="POST" action="{{ route('groups.levels.setCurrent', [$group, $lv]) }}"
                                          onsubmit="return confirm('Repositionner le groupe sur {{ $lv->level }} comme niveau actuel ?\n\nLes niveaux précédents seront marqués terminés, les suivants remis en attente.')">
                                        @csrf
                                        <button type="submit"
                                                title="Définir comme niveau actuel"
                                                class="w-6 h-6 rounded flex items-center justify-center text-gray-200 hover:text-indigo-600 hover:bg-indigo-50 transition-all opacity-0 group-hover/row:opacity-100">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        </button>
                                    </form>
                                </td>

                                {{-- Supprimer --}}
                                <td class="px-2 py-2.5">
                                    <form method="POST" action="{{ route('groups.levels.destroy', [$group, $lv]) }}"
                                          onsubmit="return confirm('Supprimer le niveau {{ $lv->level }} ?')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="w-6 h-6 rounded flex items-center justify-center text-gray-200 hover:text-red-500 hover:bg-red-50 transition-all opacity-0 group-hover/row:opacity-100">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Totals footer --}}
            @php
                $totalMonths     = $group->levelConfigs->sum('months');
                $totalDelayDaysT = $group->levelConfigs->sum('delay_days');
                $totalRevenue    = $group->levelConfigs->sum(fn($l) => $l->months * $l->monthly_price);
                $delayLabelT     = $totalDelayDaysT > 0
                    ? ($totalDelayDaysT % 30 === 0
                        ? '+'.($totalDelayDaysT/30).'m'
                        : ($totalDelayDaysT % 7 === 0
                            ? '+'.($totalDelayDaysT/7).' sem.'
                            : '+'.$totalDelayDaysT.' j'))
                    : null;
            @endphp
            <div class="px-5 py-3 bg-gray-50/50 border-t border-gray-100 flex flex-wrap gap-6 text-xs text-gray-500">
                <span>Durée totale : <strong class="text-gray-700">{{ $totalMonths }} mois</strong>
                    @if($delayLabelT)<span class="text-amber-600"> {{ $delayLabelT }} décalage</span>@endif
                </span>
                <span>Revenu estimé/élève : <strong class="text-gray-700">{{ number_format($totalRevenue, 0) }} Dh</strong></span>
                <span class="text-gray-400 ml-auto">Fin prévue de la formation : <strong class="text-gray-600">
                    @if($group->levelConfigs->where('started_at', '!=', null)->count() > 0)
                        {{ $group->levelConfigs->sortBy('order')->last()?->expected_end_date?->format('d/m/Y') ?? '—' }}
                    @else
                        —
                    @endif
                </strong></span>
            </div>
        @else
            <div class="px-5 py-10 text-center space-y-3">
                <p class="text-sm text-gray-400">Aucun niveau configuré pour ce groupe.</p>
                <form method="POST" action="{{ route('groups.levels.defaults', $group) }}">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">⚡ Créer A1 → C2 avec les valeurs par défaut</button>
                </form>
            </div>
        @endif
    </div>

    {{-- ═══════════════════ FINANCIAL HEALTH ═══════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Collection this month --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="font-semibold text-sm">Collecte — {{ now()->translatedFormat('F Y') }}</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Paiements reçus ce mois</p>
                </div>
                <a href="{{ route('payments.index', ['group_id' => $group->id]) }}" class="btn-secondary btn-xs">Tous les paiements →</a>
            </div>
            <div class="card-body space-y-4">
                <div class="flex justify-between items-end">
                    <div>
                        <span class="text-2xl font-bold text-blue-600">{{ number_format($financials['collected_month'], 0) }}</span>
                        <span class="text-sm text-gray-400 ml-1">Dh</span>
                    </div>
                    <div class="text-right text-xs text-gray-400">
                        <span>sur {{ number_format($financials['expected_month'], 0) }} Dh attendus</span>
                        <span class="ml-2 font-semibold text-gray-700">{{ round($collectPct) }}%</span>
                    </div>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                    <div class="h-3 rounded-full transition-all duration-700"
                         style="width:{{ $collectPct }}%; background: linear-gradient(90deg,#3b82f6,#06b6d4);"></div>
                </div>
                <div class="grid grid-cols-3 gap-3 pt-1">
                    <div class="text-center bg-gray-50 rounded-lg py-2">
                        <p class="text-xs text-gray-400">Total historique</p>
                        <p class="text-sm font-bold text-gray-800">{{ number_format($financials['total_collected'], 0) }} Dh</p>
                    </div>
                    <div class="text-center {{ $financials['overdue_count']>0 ? 'bg-red-50' : 'bg-gray-50' }} rounded-lg py-2">
                        <p class="text-xs text-gray-400">En retard</p>
                        <p class="text-sm font-bold {{ $financials['overdue_count']>0 ? 'text-red-600' : 'text-gray-400' }}">
                            {{ $financials['overdue_count'] > 0 ? number_format($financials['overdue_amount'],0).' Dh' : '—' }}
                        </p>
                    </div>
                    <div class="text-center bg-gray-50 rounded-lg py-2">
                        <p class="text-xs text-gray-400">Gelés</p>
                        <p class="text-sm font-bold text-indigo-600">{{ $financials['frozen_count'] ?: '—' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Schedule + next session --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="font-semibold text-sm">Horaire & prochaine séance</h3>
                    @if($attendanceRate !== null)
                        <p class="text-xs text-gray-400 mt-0.5">Présence (90j) :
                            <span class="font-semibold {{ $attendanceRate >= 75 ? 'text-emerald-600' : ($attendanceRate >= 50 ? 'text-amber-500' : 'text-red-500') }}">{{ $attendanceRate }}%</span>
                        </p>
                    @endif
                </div>
                <a href="{{ route('groups.scheduleBuilder', $group) }}" class="btn-primary btn-xs">✏ Modifier</a>
            </div>
            <div class="card-body space-y-3">
                @php
                    $dayLabelsMap = ['Mon'=>'Lun','Tue'=>'Mar','Wed'=>'Mer','Thu'=>'Jeu','Fri'=>'Ven','Sat'=>'Sam','Sun'=>'Dim'];
                    $schedule     = $group->schedule ?? [];
                    $dayColors    = ['Mon'=>'blue','Tue'=>'purple','Wed'=>'green','Thu'=>'amber','Fri'=>'red','Sat'=>'cyan','Sun'=>'gray'];
                @endphp
                @if(count($schedule) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($schedule as $slot)
                            @php $c = $dayColors[$slot['day']] ?? 'gray'; @endphp
                            <span class="inline-flex items-center gap-1.5 bg-{{ $c }}-50 border border-{{ $c }}-200 text-{{ $c }}-700 rounded-full px-3 py-1 text-xs font-medium">
                                <span class="font-bold">{{ $dayLabelsMap[$slot['day']] ?? $slot['day'] }}</span>
                                <span>{{ $slot['time'] }}{{ isset($slot['endTime']) ? ' → '.$slot['endTime'] : '' }}</span>
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-400 italic">Aucun horaire défini.</p>
                @endif

                @if($nextSession)
                    <div class="rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-blue-500 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs text-blue-500 font-medium">Prochaine séance</p>
                            <p class="text-sm font-bold text-blue-800">{{ $nextSession->scheduled_at->translatedFormat('l d F') }}</p>
                            <p class="text-xs text-blue-600">{{ $nextSession->scheduled_at->format('H:i') }}
                                @if($nextSession->classroom) · {{ $nextSession->classroom->name }} @endif
                            </p>
                        </div>
                        <a href="{{ route('attendance.session', $nextSession) }}" class="btn-primary btn-xs flex-shrink-0">Présences</a>
                    </div>
                @elseif($sessionStats['upcoming'] === 0)
                    <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-700">
                        Aucune séance planifiée —
                        <a href="{{ route('groups.generateSessions', $group) }}" class="font-semibold underline">générer les séances</a>
                    </div>
                @endif

                @if($lastSession)
                    <div class="flex items-center gap-2 text-xs text-gray-400 pt-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Dernière séance : <span class="text-gray-600 font-medium">{{ $lastSession->scheduled_at->translatedFormat('d/m/Y') }}</span>
                        @if($sessionStats['upcoming'] > 1)
                            <span class="ml-auto">{{ $sessionStats['upcoming'] }} séances à venir</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══════════════════ STUDENTS (tabbed) ═══════════════════ --}}
    <div class="card" x-data="{ tab: 'active' }">
        <div class="card-header border-b-0 pb-0">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-emerald-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Étudiants</h3>
            </div>
            <a href="{{ route('students.create') }}?group_id={{ $group->id }}" class="btn-primary btn-xs">+ Inscrire</a>
        </div>

        {{-- Tabs --}}
        <div class="flex gap-0 border-b border-gray-100 px-5 mt-3">
            <button @click="tab='active'"
                    :class="tab==='active' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2.5 text-sm transition-colors -mb-px">
                Actifs <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700">{{ $activeStudents->count() }}</span>
            </button>
            @if($pausedStudents->count() > 0)
            <button @click="tab='paused'"
                    :class="tab==='paused' ? 'border-b-2 border-amber-500 text-amber-600 font-semibold' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2.5 text-sm transition-colors -mb-px">
                En pause <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700">{{ $pausedStudents->count() }}</span>
            </button>
            @endif
            @if($droppedStudents->count() > 0)
            <button @click="tab='dropped'"
                    :class="tab==='dropped' ? 'border-b-2 border-gray-400 text-gray-600 font-semibold' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2.5 text-sm transition-colors -mb-px">
                Abandonnés <span class="ml-1.5 text-xs px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $droppedStudents->count() }}</span>
            </button>
            @endif
        </div>

        {{-- Active tab --}}
        <div x-show="tab==='active'" class="divide-y divide-gray-50">
            @php
                $payLabels   = ['pending'=>'En attente','partial'=>'Partiel','paid'=>'Payé','overdue'=>'En retard','frozen'=>'Gelé','waived'=>'Annulé'];
                $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
                $statusLabelMap = ['active'=>'Actif','paused'=>'En pause','completed'=>'Terminé','dropped'=>'Abandonné'];
            @endphp
            @forelse($activeStudents as $student)
                @php
                    $ag = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                    $statusColor = \App\Models\Student::statusColor($student->status);
                    $urgentPay = $student->payments
                        ->whereNotIn('status', ['paid','waived'])
                        ->sortBy(fn($p) => match($p->status) {
                            'overdue' => 0, 'partial' => 1, 'pending' => 2, default => 3,
                        })->first();
                    $isUpToDate = !$urgentPay;
                    $waNumber = preg_replace('/\D/', '', $student->phone ?? '');
                    if (strlen($waNumber) === 10 && str_starts_with($waNumber, '0')) {
                        $waNumber = '212' . substr($waNumber, 1);
                    }
                @endphp
                <div class="px-4 py-3 flex items-center gap-3 hover:bg-gray-50/70 transition-colors group">

                    {{-- Avatar --}}
                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-sm font-bold shadow-sm flex-shrink-0"
                         style="background: {{ $ag }};">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </div>

                    {{-- Name + phone --}}
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('students.show', $student) }}"
                           class="text-sm font-semibold text-gray-800 hover:text-blue-600 transition-colors block truncate">
                            {{ $student->full_name }}
                        </a>
                        <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                            @if($student->phone)
                                <span class="text-xs text-gray-400">{{ $student->phone }}</span>
                            @endif
                            @if($student->enrolled_at)
                                <span class="text-xs text-gray-300">·</span>
                                <span class="text-xs text-gray-400">{{ $student->enrolled_at->format('d/m/Y') }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Inline status dropdown --}}
                    <div x-data="{ open: false }" class="relative flex-shrink-0">
                        <button @click="open=!open"
                                class="badge badge-{{ $statusColor }} cursor-pointer hover:opacity-80 flex items-center gap-0.5">
                            {{ $statusLabelMap[$student->status] ?? ucfirst($student->status) }}
                            <svg class="w-2.5 h-2.5 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" @click.outside="open=false" x-transition
                             class="absolute top-full mt-1 right-0 bg-white border border-gray-200 rounded-xl shadow-xl z-30 py-1 w-40">
                            @foreach($statusLabelMap as $v => $l)
                                <form method="POST" action="{{ route('students.status', $student) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $v }}">
                                    <button type="submit"
                                            class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 {{ $student->status === $v ? 'font-semibold text-blue-600' : 'text-gray-700' }}">
                                        {{ $l }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>

                    {{-- Payment badge (clickable → collect modal) --}}
                    <div class="flex-shrink-0 text-right min-w-[110px]">
                        @if($isUpToDate)
                            <span class="inline-flex items-center gap-1 text-xs text-emerald-600 font-medium bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                À jour
                            </span>
                        @else
                            @php $pc = \App\Models\Payment::statusColor($urgentPay->status); @endphp
                            <button type="button"
                                    @click="openCollect({
                                        id:        {{ $urgentPay->id }},
                                        student:   '{{ addslashes($student->full_name) }}',
                                        period:    '{{ $urgentPay->period_start->format('M Y') }}',
                                        due:       {{ (float)$urgentPay->amount_due }},
                                        paid:      {{ (float)$urgentPay->amount_paid }},
                                        remaining: {{ (float)$urgentPay->amount_remaining }}
                                    })"
                                    class="badge badge-{{ $pc }} cursor-pointer hover:opacity-80 text-xs">
                                {{ $payLabels[$urgentPay->status] ?? ucfirst($urgentPay->status) }}
                                <svg class="w-2.5 h-2.5 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            </button>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Éch. {{ $urgentPay->due_date->format('d/m') }}
                                @if($urgentPay->amount_remaining > 0)
                                    · <span class="{{ $urgentPay->status === 'overdue' ? 'text-red-500 font-semibold' : 'text-gray-600' }}">{{ number_format($urgentPay->amount_remaining, 0) }} Dh</span>
                                @endif
                            </p>
                        @endif
                    </div>

                    {{-- Quick actions: WhatsApp + Profile --}}
                    <div class="flex items-center gap-1 flex-shrink-0">
                        @if($waNumber && $urgentPay && $urgentPay->status === 'overdue')
                            @php
                                $msg = urlencode("Bonjour {$student->full_name}, votre paiement de ".number_format($urgentPay->amount_remaining,0)." Dh ({$group->code}) est en retard (éch. {$urgentPay->due_date->format('d/m/Y')}). Merci de régulariser.");
                            @endphp
                            <a href="https://wa.me/{{ $waNumber }}?text={{ $msg }}" target="_blank"
                               class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 transition-colors"
                               title="Rappel WhatsApp">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            </a>
                        @endif
                        <a href="{{ route('students.show', $student) }}"
                           class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors opacity-0 group-hover:opacity-100"
                           title="Voir profil">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-400">Aucun étudiant actif</div>
            @endforelse
        </div>

        {{-- Paused tab --}}
        @if($pausedStudents->count() > 0)
        <div x-show="tab==='paused'" class="divide-y divide-gray-50">
            @foreach($pausedStudents as $student)
                @php
                    $ag = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                    $frozenBalance = $student->frozen_balance ?? 0;
                @endphp
                <div class="px-4 py-3 flex items-center gap-3 hover:bg-gray-50/70 transition-colors group">
                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-sm font-bold shadow-sm flex-shrink-0"
                         style="background: {{ $ag }};">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('students.show', $student) }}"
                           class="text-sm font-semibold text-gray-800 hover:text-blue-600 transition-colors block truncate">
                            {{ $student->full_name }}
                        </a>
                        @if($student->phone)
                            <p class="text-xs text-gray-400">{{ $student->phone }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        @if($frozenBalance > 0)
                            <span class="text-xs text-indigo-600 font-medium bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-200">
                                Crédit : {{ number_format($frozenBalance, 0) }} Dh
                            </span>
                        @endif
                        {{-- Inline status change --}}
                        <div x-data="{ open: false }" class="relative">
                            <button @click="open=!open"
                                    class="badge badge-yellow cursor-pointer hover:opacity-80 flex items-center gap-0.5 text-xs">
                                En pause
                                <svg class="w-2.5 h-2.5 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" @click.outside="open=false" x-transition
                                 class="absolute top-full mt-1 right-0 bg-white border border-gray-200 rounded-xl shadow-xl z-30 py-1 w-40">
                                @foreach($statusLabelMap as $v => $l)
                                    <form method="POST" action="{{ route('students.status', $student) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $v }}">
                                        <button type="submit"
                                                class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 {{ $student->status === $v ? 'font-semibold text-blue-600' : 'text-gray-700' }}">
                                            {{ $l }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                        <a href="{{ route('students.show', $student) }}"
                           class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors opacity-0 group-hover:opacity-100"
                           title="Voir profil">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        @endif

        {{-- Dropped tab --}}
        @if($droppedStudents->count() > 0)
        <div x-show="tab==='dropped'" class="divide-y divide-gray-50">
            @foreach($droppedStudents as $student)
                @php $ag = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)]; @endphp
                <div class="px-5 py-3 flex items-center gap-4 hover:bg-gray-50/50 transition-colors group opacity-75">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 grayscale"
                         style="background: {{ $ag }};">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="text-sm text-gray-600 block truncate line-through">{{ $student->full_name }}</span>
                        @if($student->enrolled_at)
                            <p class="text-xs text-gray-400">Inscrit le {{ $student->enrolled_at->format('d/m/Y') }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="badge badge-gray text-xs">Abandonné</span>
                        <a href="{{ route('students.show', $student) }}"
                           class="btn-ghost btn-xs opacity-0 group-hover:opacity-100 transition-opacity">Voir →</a>
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- ═══════════════════ SESSIONS ═══════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Upcoming sessions --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-blue-500 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="font-semibold text-sm">À venir <span class="text-gray-400 font-normal">({{ $sessionStats['upcoming'] }})</span></h3>
                </div>
                <a href="{{ route('groups.sessions', $group) }}" class="btn-secondary btn-xs">Toutes →</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($upcomingSessions as $session)
                    <div class="px-5 py-3 flex items-center gap-3 hover:bg-gray-50/70">
                        <div class="flex-shrink-0 text-center w-12">
                            <p class="text-lg font-bold text-blue-600 leading-none">{{ $session->scheduled_at->format('d') }}</p>
                            <p class="text-[10px] text-gray-400 uppercase">{{ $session->scheduled_at->translatedFormat('M') }}</p>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-700">{{ $session->scheduled_at->translatedFormat('l') }}</p>
                            <p class="text-xs text-gray-400">
                                {{ $session->scheduled_at->format('H:i') }}
                                @if($session->classroom) · {{ $session->classroom->name }} @endif
                            </p>
                        </div>
                        <a href="{{ route('attendance.session', $session) }}" class="btn-ghost btn-xs">Présences</a>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-gray-400">Aucune séance planifiée</div>
                @endforelse
            </div>
        </div>

        {{-- Recent sessions --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-emerald-500 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="font-semibold text-sm">Récentes <span class="text-gray-400 font-normal">({{ $sessionStats['conducted'] }} tenues)</span></h3>
                </div>
                @if($sessionStats['skipped'] > 0)
                    <span class="text-xs text-amber-600 bg-amber-50 border border-amber-200 rounded-full px-2 py-0.5">{{ $sessionStats['skipped'] }} sautée(s)</span>
                @endif
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recentSessions as $session)
                    @php $sc2 = ['conducted'=>'green','skipped'=>'red','cancelled'=>'yellow'][$session->status] ?? 'gray';
                         $sl2 = ['conducted'=>'Tenue','skipped'=>'Sautée','cancelled'=>'Annulée'][$session->status] ?? ucfirst($session->status);
                    @endphp
                    <div class="px-5 py-3 flex items-center gap-3 hover:bg-gray-50/70">
                        <div class="flex-shrink-0 text-center w-12">
                            <p class="text-sm font-bold text-gray-700 leading-none">{{ $session->scheduled_at->format('d') }}</p>
                            <p class="text-[10px] text-gray-400 uppercase">{{ $session->scheduled_at->translatedFormat('M') }}</p>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-700">{{ $session->scheduled_at->translatedFormat('l') }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $session->notes ? substr($session->notes, 0, 50) : $session->scheduled_at->format('H:i') }}</p>
                        </div>
                        <span class="badge badge-{{ $sc2 }} text-xs flex-shrink-0">{{ $sl2 }}</span>
                        @if($session->status === 'conducted')
                            <a href="{{ route('attendance.session', $session) }}" class="btn-ghost btn-xs flex-shrink-0">Présences</a>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-gray-400">Aucune séance passée</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ═══════════════════ DETAILS / PACKS / COMPENSATION ═══════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Info + status --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Détails du groupe</h3></div>
            <div class="card-body space-y-2.5 text-sm">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500">Prix mensuel</span>
                    <span class="font-semibold text-gray-900">{{ number_format($group->monthly_price, 0) }} Dh</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-500">Remplissage</span>
                    <span class="font-medium {{ $pct >= 100 ? 'text-emerald-600' : 'text-gray-700' }}">{{ $studentCount }} / {{ $group->planned_threshold }}
                        <span class="text-xs text-gray-400">({{ round($pct) }}%)</span>
                    </span>
                </div>
                @if($group->launch_date)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Lancé le</span>
                        <span class="text-gray-700">{{ $group->launch_date->format('d/m/Y') }}</span>
                    </div>
                @endif
                @if($group->formation)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Formation</span>
                        <a href="{{ route('formations.show', $group->formation) }}" class="text-blue-600 hover:underline font-medium">{{ $group->formation->name }}</a>
                    </div>
                @endif
                <div class="pt-1">
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="h-2 rounded-full" style="width:{{ $pct }}%; background: {{ $fillGrad }};"></div>
                    </div>
                </div>
            </div>
            <div class="px-5 pb-4 border-t border-gray-100 pt-4">
                <p class="text-xs font-medium text-gray-500 mb-2">Changer le statut</p>
                <form method="POST" action="{{ route('groups.status', $group) }}" class="flex gap-2">
                    @csrf
                    <select name="status" class="form-select flex-1 text-xs">
                        @foreach($statusLabels as $v => $l)
                            <option value="{{ $v }}" @selected($group->status===$v)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary btn-sm">OK</button>
                </form>
            </div>
        </div>

        {{-- Packs --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Packs de paiement</h3></div>
            <div class="card-body divide-y divide-gray-50">
                @forelse($group->packs as $pack)
                    <div class="py-2.5 flex justify-between items-center">
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $pack->label }}</p>
                            <p class="text-xs text-gray-400">{{ $pack->months }} mois</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900">{{ number_format($pack->price, 0) }} Dh</p>
                            @if($pack->is_default) <span class="badge-blue text-[10px]">Défaut</span> @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 py-4 text-center italic">Aucun pack — prix mensuel standard</p>
                @endforelse
            </div>
        </div>

        {{-- Teacher compensation --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-sm">Compensation professeur</h3>
                @if($group->teacher)
                    <a href="{{ route('teachers.salary', $group->teacher) }}" class="btn-secondary btn-xs">Salaire →</a>
                @endif
            </div>
            <div class="card-body text-sm">
                @if($group->teacherCompensation)
                    @php $comp = $group->teacherCompensation; @endphp
                    <div class="space-y-2.5">
                        @if($comp->model === 'percentage_revenue')
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500">Modèle</span>
                                <span class="badge-blue">Pourcentage du CA</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500">Taux</span>
                                <span class="font-semibold text-gray-900">{{ $comp->percentage }}%</span>
                            </div>
                            @if($financials['collected_month'] > 0)
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Estimé ce mois</span>
                                    <span class="font-semibold text-emerald-600">{{ number_format($financials['collected_month'] * $comp->percentage / 100, 0) }} Dh</span>
                                </div>
                            @endif
                        @else
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500">Modèle</span>
                                <span class="badge-blue">Fixe mensuel</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500">Montant</span>
                                <span class="font-semibold text-gray-900">{{ number_format($comp->amount, 0) }} Dh / mois</span>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="py-4 text-center text-xs text-gray-400 italic">Aucune compensation définie</div>
                    @if($group->teacher)
                        <div class="text-center">
                            <a href="{{ route('teachers.salary', $group->teacher) }}" class="btn-primary btn-xs">Configurer →</a>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- ═══════════════════ COLLECT PAYMENT MODAL ═══════════════════ --}}
    <div x-show="collectDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="collectDialog=false">
        <div class="modal-box max-w-md" @click.stop>
            <div class="modal-header">
                <div>
                    <h3 class="font-semibold text-gray-900">Encaisser le paiement</h3>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="collectPayment.student + ' · ' + collectPayment.period"></p>
                </div>
                <button @click="collectDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <template x-if="collectDialog">
                <form method="POST" :action="'/payments/'+collectPayment.id+'/collect'">
                    @csrf
                    @method('PATCH')
                    <div class="modal-body space-y-4">
                        <div class="grid grid-cols-3 gap-3 p-3 bg-gray-50 rounded-xl text-center text-xs">
                            <div>
                                <p class="font-semibold text-gray-900" x-text="collectPayment.due + ' Dh'"></p>
                                <p class="text-gray-500">Montant dû</p>
                            </div>
                            <div>
                                <p class="font-semibold text-emerald-600" x-text="collectPayment.paid + ' Dh'"></p>
                                <p class="text-gray-500">Déjà payé</p>
                            </div>
                            <div>
                                <p class="font-semibold text-red-600" x-text="collectPayment.remaining + ' Dh'"></p>
                                <p class="text-gray-500">Reste</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="form-group mb-0">
                                <label class="form-label">Montant (Dh)</label>
                                <input type="number" name="amount_paid" class="form-input"
                                       x-model="collectForm.amount_paid" min="0" step="0.01" required autofocus>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Méthode</label>
                                <select name="method" class="form-select" x-model="collectForm.method">
                                    <option value="cash">Espèces</option>
                                    <option value="bank">Virement</option>
                                    <option value="mobile">Mobile</option>
                                    <option value="cheque">Chèque</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Notes (optionnel)</label>
                            <textarea name="notes" class="form-textarea" rows="2"
                                      x-model="collectForm.notes" placeholder="Note…"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" @click="collectDialog=false" class="btn-secondary btn-sm">Annuler</button>
                        <button type="submit" class="btn-success btn-sm">Encaisser</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
</x-layouts.app>
