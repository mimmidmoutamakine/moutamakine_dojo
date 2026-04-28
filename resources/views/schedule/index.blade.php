<x-layouts.app title="Planning">
@php
    $dayLabels = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
    $dayShort  = ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'];
    $today     = \Carbon\Carbon::today();

    // Index of today in the 0–6 Mon-Sun array
    $activeMobileDay = 0;
    foreach ($days as $i => $day) {
        if ($day['date']->isSameDay($today)) { $activeMobileDay = $i; break; }
    }

    // Level → left-border class (static strings for Tailwind detection)
    $lvBorder = [
        'emerald' => 'border-l-emerald-400',
        'teal'    => 'border-l-teal-400',
        'blue'    => 'border-l-blue-400',
        'indigo'  => 'border-l-indigo-400',
        'purple'  => 'border-l-purple-400',
        'rose'    => 'border-l-rose-400',
        'gray'    => 'border-l-gray-300',
    ];

    $filterParams = array_filter(request()->only(['group_id','teacher_id']));
@endphp

{{-- ══ STICKY TOP BAR ══ --}}
<div class="sticky top-14 z-20 mb-4 -mx-4 px-4 py-3 sm:-mx-6 sm:px-6"
     style="background:rgba(248,250,252,.95);backdrop-filter:blur(12px);border-bottom:1px solid rgba(0,0,0,.06);box-shadow:0 1px 8px rgba(0,0,0,.06);">
    <div class="flex flex-wrap gap-y-2 gap-x-3 items-center justify-between">

        {{-- Week navigation --}}
        <div class="flex items-center gap-2">
            <a href="{{ route('schedule.index', array_merge($filterParams, ['week' => $prevWeek])) }}"
               class="w-8 h-8 flex items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:-translate-x-0.5 font-bold leading-none transition-all shadow-sm">‹</a>

            <div class="text-center min-w-[160px] px-2">
                <div class="font-semibold text-gray-900 text-sm leading-tight">
                    {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}
                </div>
                @if($isCurrentWeek)
                    <div class="inline-flex items-center gap-1 mt-0.5 text-[10px] font-bold text-blue-600 uppercase tracking-widest leading-tight">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block ring-pulse"></span>
                        Semaine en cours
                    </div>
                @endif
            </div>

            <a href="{{ route('schedule.index', array_merge($filterParams, ['week' => $nextWeek])) }}"
               class="w-8 h-8 flex items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:translate-x-0.5 font-bold leading-none transition-all shadow-sm">›</a>

            @if(!$isCurrentWeek)
                <a href="{{ route('schedule.index', $filterParams) }}"
                   class="ml-1 text-xs font-semibold text-white px-3 py-1.5 rounded-xl shadow-sm transition-all hover:-translate-y-px"
                   style="background:linear-gradient(135deg,#3b82f6,#2563eb);">
                    Aujourd'hui
                </a>
            @endif
        </div>

        {{-- Inline stats --}}
        <div class="hidden sm:flex items-center gap-1.5 flex-wrap">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-gray-100 text-xs font-semibold text-gray-600 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-gray-300"></span>{{ $stats['total'] }} séances
            </span>
            @if($stats['conducted'] > 0)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>{{ $stats['conducted'] }} tenues
            </span>
            @endif
            @if($stats['scheduled'] > 0)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-100 text-xs font-semibold text-blue-600">
                <span class="w-2 h-2 rounded-full bg-blue-400"></span>{{ $stats['scheduled'] }} à venir
            </span>
            @endif
            @if($stats['skipped'] > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-xs font-semibold text-red-600">
                    <span class="w-2 h-2 rounded-full bg-red-400"></span>{{ $stats['skipped'] }} sautées
                </span>
            @endif
            @if($stats['no_classroom'] > 0)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 text-xs font-semibold text-orange-600">
                    🚪 {{ $stats['no_classroom'] }} sans salle
                </span>
            @endif
            @if($stats['needs_attendance'] > 0)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-600">
                    📋 {{ $stats['needs_attendance'] }} présences
                </span>
            @endif
        </div>

        {{-- Compact filters --}}
        @unless($isTeacherRole)
        <form method="GET" action="{{ route('schedule.index') }}" class="flex gap-1.5 items-center flex-wrap">
            <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
            <select name="group_id" class="form-select text-xs py-1.5">
                <option value="">Tous les groupes</option>
                @foreach($groups as $g)
                    <option value="{{ $g->id }}" @selected(request('group_id') == $g->id)>{{ $g->code }}</option>
                @endforeach
            </select>
            <select name="teacher_id" class="form-select text-xs py-1.5">
                <option value="">Tous les profs</option>
                @foreach($teachers as $t)
                    <option value="{{ $t->id }}" @selected(request('teacher_id') == $t->id)>{{ $t->full_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary btn-xs">Filtrer</button>
            @if(request('group_id') || request('teacher_id'))
                <a href="{{ route('schedule.index', ['week' => $weekStart->toDateString()]) }}"
                   class="btn-secondary btn-xs text-gray-400 hover:text-gray-600">✕</a>
            @endif
        </form>
        @endunless
    </div>
</div>

{{-- Flash --}}
@if(session('success'))
    <div class="alert alert-success mb-4">{{ session('success') }}</div>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- DESKTOP: 7-column week grid                                    --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="hidden md:block overflow-x-auto rounded-2xl ring-1 ring-gray-950/5 shadow-sm bg-white mb-6">
    <div class="grid grid-cols-7 min-w-[700px] divide-x divide-gray-100/80">

        {{-- ── Day header row ── --}}
        @foreach($days as $i => $day)
            @php
                $isToday = $day['date']->isSameDay($today);
                $isPast  = $day['date']->lt($today) && !$isToday;
                $cnt     = $day['sessions']->count();
            @endphp
            <div class="px-2 py-2.5 text-center border-b border-gray-100"
                 style="{{ $isToday ? 'background:linear-gradient(180deg,#eff6ff 0%,#f0f9ff 100%);' : 'background:#f8fafc;' }}">
                <div class="text-[10px] font-bold uppercase tracking-widest mb-1
                             {{ $isToday ? 'text-blue-500' : 'text-gray-400' }}">{{ $dayShort[$i] }}</div>
                @if($isToday)
                    <div class="w-7 h-7 rounded-full mx-auto flex items-center justify-center text-sm font-bold text-white leading-none shadow-sm"
                         style="background:linear-gradient(135deg,#3b82f6,#2563eb);">
                        {{ $day['date']->format('d') }}
                    </div>
                @else
                    <div class="text-lg font-bold leading-tight {{ $isPast ? 'text-gray-300' : 'text-gray-700' }}">
                        {{ $day['date']->format('d') }}
                    </div>
                @endif
                @if($cnt > 0)
                    <div class="mt-1 text-[10px] font-semibold {{ $isToday ? 'text-blue-400' : 'text-gray-400' }}">
                        {{ $cnt }}
                    </div>
                @endif
            </div>
        @endforeach

        {{-- ── Session cards per column ── --}}
        @foreach($days as $i => $day)
            @php $isToday = $day['date']->isSameDay($today); @endphp
            <div class="p-1.5 space-y-1.5 min-h-[72px]"
                 style="{{ $isToday ? 'background:linear-gradient(180deg,rgba(239,246,255,.35) 0%,transparent 100%);' : '' }}">

                @forelse($day['sessions'] as $session)
                    @php
                        $g            = $session->group;
                        $lvColor      = $g ? \App\Models\Group::levelColor($g->level ?? '') : 'gray';
                        $lvBorderCls  = $lvBorder[$lvColor] ?? 'border-l-gray-300';
                        $endTime      = $session->scheduled_at->copy()->addMinutes($session->duration_min ?? 90);
                        $isRattrapage = in_array($session->type, ['compensation','makeup']);
                        $isIntro      = $session->type === 'intro';
                        $missingRoom  = !($session->classroom_id ?? $g?->classroom_id ?? $centerDefaultClsId) && in_array($session->status, ['scheduled','conducted']);
                        $needsAtt     = $session->status === 'conducted' && $session->student_attendances_count === 0;
                        $studentCnt   = $g->active_students_count ?? 0;

                        $cardCls = match(true) {
                            $session->status === 'cancelled' => 'bg-gray-50 border border-gray-200 opacity-40',
                            $session->status === 'skipped'   => 'bg-gray-50 border border-dashed border-gray-300 opacity-55',
                            $isRattrapage                    => 'bg-amber-50 border border-dashed border-amber-300 border-l-[3px] border-l-amber-400 shadow-sm hover:shadow-md',
                            $isIntro                         => 'bg-violet-50 border border-violet-200 border-l-[3px] border-l-violet-400 shadow-sm hover:shadow-md',
                            $session->status === 'conducted' => 'bg-white border border-gray-100 border-l-[3px] border-l-emerald-400 shadow-sm',
                            default                          => 'bg-white border border-gray-100 border-l-[3px] '.$lvBorderCls.' shadow-sm hover:shadow-md hover:-translate-y-px',
                        };
                    @endphp

                    @php
                        // Find the matching schedule slot's classroom (the true recurring default)
                        $slotClsId = null;
                        if ($g && $g->schedule) {
                            $sessionDayKey = $session->scheduled_at->format('D'); // Mon, Tue…
                            $sessionTime   = $session->scheduled_at->format('H:i');
                            foreach ($g->schedule as $sl) {
                                if (($sl['day'] ?? '') === $sessionDayKey && ($sl['time'] ?? '') === $sessionTime) {
                                    $slotClsId = ($sl['classroom_id'] ?? null) ?: null;
                                    break;
                                }
                            }
                        }
                        // Effective: session override → slot default → group default → centre default
                        $inheritedClsId   = $slotClsId ?? $g?->classroom_id ?? $centerDefaultClsId;
                        $effectiveClsId   = $session->classroom_id ?? $inheritedClsId;
                        $isOverride       = $session->classroom_id !== null && $session->classroom_id !== $inheritedClsId;
                        $clsSource        = $isOverride ? null
                                          : ($slotClsId           ? 'horaire'
                                          : ($g?->classroom_id    ? 'groupe'
                                          : ($centerDefaultClsId  ? 'centre' : null)));
                        $sessionConflicts = $conflicts[$session->id] ?? [];
                        $hasConflict      = count($sessionConflicts) > 0;
                    @endphp

                    <div class="rounded-lg {{ $cardCls }} text-[11px]"
                         x-data="{ selectedId: @js($effectiveClsId), hasOverride: @js($isOverride), rescheduleOpen: false }">

                        {{-- Top: time + type badge --}}
                        <div class="px-2 pt-1.5 pb-1">
                            <div class="flex items-center justify-between gap-1 mb-0.5">
                                <span class="font-bold text-gray-800 tabular-nums leading-none">
                                    {{ $session->scheduled_at->format('H:i') }}<span class="text-gray-400 font-normal mx-0.5">–</span>{{ $endTime->format('H:i') }}
                                </span>
                                <div class="flex gap-0.5 flex-shrink-0">
                                    @if($isRattrapage)
                                        <span class="text-[9px] font-bold px-1 py-px rounded bg-amber-200 text-amber-800 uppercase tracking-wide">RAT</span>
                                    @elseif($isIntro)
                                        <span class="text-[9px] font-bold px-1 py-px rounded bg-violet-200 text-violet-800 uppercase tracking-wide">INTRO</span>
                                    @endif
                                    @if($session->status === 'conducted')
                                        <span class="text-[9px] font-bold px-1 py-px rounded bg-emerald-100 text-emerald-700">✓</span>
                                    @elseif($session->status === 'skipped')
                                        <span class="text-[9px] font-bold px-1 py-px rounded bg-gray-200 text-gray-500">—</span>
                                    @elseif($session->status === 'cancelled')
                                        <span class="text-[9px] font-bold px-1 py-px rounded bg-gray-100 text-gray-400">✕</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Group link + level --}}
                            @if($g)
                                <a href="{{ route('groups.show', $g) }}"
                                   class="inline-flex items-center gap-0.5 font-bold text-{{ $lvColor }}-600 hover:underline leading-tight">
                                    @if($g->type === 'language')
                                        {!! \App\Models\Group::langFlag($g->language ?? '') !!}
                                    @endif
                                    <span>{{ $g->code }}</span>
                                    @if($g->level)
                                        <span class="ml-0.5 text-[9px] font-bold px-1 py-px rounded
                                                     bg-{{ $lvColor }}-100 text-{{ $lvColor }}-700 leading-4">{{ $g->level }}</span>
                                    @endif
                                </a>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif

                            {{-- Teacher + count --}}
                            <div class="flex items-center justify-between mt-0.5 text-gray-400 leading-none">
                                <span class="truncate max-w-[75px]">{{ $g?->teacher?->full_name ?? '—' }}</span>
                                <span class="flex items-center gap-0.5 flex-shrink-0">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    {{ $studentCnt }}
                                </span>
                            </div>
                        </div>

                        {{-- Classroom row --}}
                        <div class="px-2 pb-1 border-t border-gray-100/70 mt-0.5">
                            @if($isTeacherRole)
                                {{-- Teacher: read-only --}}
                                @if($effectiveClsId)
                                    <span class="mt-1 inline-block text-[10px] text-gray-500">
                                        🏫 {{ $classrooms->firstWhere('id', $effectiveClsId)?->name }}
                                    </span>
                                @endif
                            @else
                                {{-- Admin: dropdown + optional reset --}}
                                <div class="flex items-center gap-0.5 mt-1">
                                    <select x-model="selectedId"
                                            @change="hasOverride = true; saveClassroom({{ $session->id }}, selectedId)"
                                            class="flex-1 min-w-0 text-[10px] rounded border py-0.5 px-1 focus:outline-none focus:ring-1 focus:ring-blue-400 bg-white transition-colors
                                                   {{ $hasConflict
                                                      ? 'border-red-300 text-red-700 bg-red-50'
                                                      : ($effectiveClsId ? 'border-gray-200 text-gray-600' : 'border-orange-200 text-orange-500 bg-orange-50') }}">
                                        <option value="">— aucune —</option>
                                        @foreach($classrooms->where('is_active', true) as $cls)
                                            <option value="{{ $cls->id }}">
                                                {{ $cls->name }} ({{ $cls->capacity }})
                                            </option>
                                        @endforeach
                                    </select>
                                    {{-- Reset button: only when the session overrides the schedule default --}}
                                    @if($isOverride)
                                        <button title="Revenir à la salle de l'horaire ({{ $classrooms->firstWhere('id', $inheritedClsId)?->name ?? '—' }})"
                                                @click="selectedId = @js($inheritedClsId); hasOverride = false; saveClassroom({{ $session->id }}, @js($inheritedClsId))"
                                                class="flex-shrink-0 w-4 h-4 rounded text-gray-300 hover:text-red-400 hover:bg-red-50 transition-colors flex items-center justify-center text-[10px] leading-none">↺</button>
                                    @endif
                                </div>
                                {{-- Inherited source label --}}
                                @if($clsSource)
                                    <span class="text-[9px] text-gray-300 leading-none">↑ {{ $clsSource }}</span>
                                @endif

                                {{-- Conflict warnings --}}
                                @foreach($sessionConflicts as $c)
                                    <div class="mt-0.5 flex items-center gap-0.5 text-[9px] font-semibold
                                                {{ $c['type'] === 'double'    ? 'text-red-600' :
                                                   ($c['type'] === 'capacity' ? 'text-orange-600' : 'text-amber-600') }}">
                                        <span>{{ $c['type'] === 'double' ? '⚠' : ($c['type'] === 'capacity' ? '👥' : '🏫') }}</span>
                                        <span>{{ $c['text'] }}</span>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        {{-- Actions --}}
                        @if(in_array($session->status, ['scheduled','conducted','skipped']))
                            <div class="px-2 pb-1.5 flex gap-1 flex-wrap">
                                @if($session->status === 'scheduled')
                                    @unless($isTeacherRole)
                                    <form method="POST" action="{{ route('sessions.skip', $session) }}"
                                          x-data
                                          @submit.prevent="if(confirm('Marquer cette séance comme sautée ?')) $el.submit()">
                                        @csrf
                                        <button type="submit"
                                                class="text-[9px] px-1.5 py-0.5 rounded-md font-bold border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 transition-all">
                                            ✕ Sauté
                                        </button>
                                    </form>
                                    @endunless
                                @elseif($session->status === 'conducted')
                                    <a href="{{ route('attendance.session', $session) }}"
                                       class="text-[9px] px-1.5 py-0.5 rounded-md font-bold border transition-all
                                              {{ $needsAtt ? 'border-amber-300 bg-amber-100 text-amber-700 hover:bg-amber-200' : 'border-gray-200 bg-gray-50 text-gray-500 hover:bg-gray-100' }}">
                                        {{ $needsAtt ? '📋 Présences !' : '📋' }}
                                    </a>
                                @elseif($session->status === 'skipped')
                                    @unless($isTeacherRole)
                                    <button @click="rescheduleOpen = !rescheduleOpen"
                                            class="text-[9px] px-1.5 py-0.5 rounded-md font-bold border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 transition-all">
                                        ↷ Reporter
                                    </button>
                                    @endunless
                                @endif
                            </div>
                        @endif

                        {{-- Reschedule panel --}}
                        <div x-show="rescheduleOpen"
                             class="border-t border-blue-100 bg-blue-50 px-2 py-2 rounded-b-lg">
                            <form method="POST" action="{{ route('sessions.reschedule', $session) }}" class="space-y-1.5">
                                @csrf @method('PATCH')
                                <input type="datetime-local" name="scheduled_at"
                                       value="{{ $session->scheduled_at->format('Y-m-d\TH:i') }}"
                                       class="w-full text-[10px] border border-blue-200 rounded px-1.5 py-0.5 focus:outline-none focus:ring-1 focus:ring-blue-400 bg-white">
                                <select name="classroom_id"
                                        class="w-full text-[10px] border border-blue-200 rounded px-1.5 py-0.5 focus:outline-none focus:ring-1 focus:ring-blue-400 bg-white">
                                    <option value="">— Salle (défaut groupe) —</option>
                                    @foreach($classrooms->where('is_active', true) as $cls)
                                        <option value="{{ $cls->id }}" @selected($session->classroom_id == $cls->id)>
                                            {{ $cls->name }} ({{ $cls->capacity }} places)
                                        </option>
                                    @endforeach
                                </select>
                                <div class="flex gap-1">
                                    <button type="submit"
                                            class="text-[10px] px-2 py-0.5 rounded bg-blue-600 text-white hover:bg-blue-700 font-semibold">OK</button>
                                    <button type="button" @click="rescheduleOpen = false"
                                            class="text-[10px] px-2 py-0.5 rounded bg-gray-200 text-gray-600 hover:bg-gray-300">✕</button>
                                </div>
                            </form>
                        </div>
                    </div>

                @empty
                    <div class="text-[10px] text-gray-200 text-center pt-3 italic">—</div>
                @endforelse
            </div>
        @endforeach

    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- MOBILE: Day-tab agenda view                                    --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="md:hidden mb-6" x-data="{ activeDay: {{ $activeMobileDay }} }">

    {{-- Mobile stats strip --}}
    <div class="flex items-center gap-1.5 flex-wrap mb-3">
        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-gray-100 text-xs font-semibold text-gray-600 shadow-sm">
            {{ $stats['total'] }} séances
        </span>
        @if($stats['conducted'] > 0)
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ $stats['conducted'] }}
        </span>
        @endif
        @if($stats['skipped'] > 0)
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-red-50 border border-red-200 text-xs font-semibold text-red-600">
                ✕ {{ $stats['skipped'] }}
            </span>
        @endif
        @if($stats['needs_attendance'] > 0)
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-600">
                📋 {{ $stats['needs_attendance'] }}
            </span>
        @endif
    </div>

    {{-- Day tab buttons --}}
    <div class="flex gap-1.5 overflow-x-auto pb-1 mb-3 scrollbar-light">
        @foreach($days as $i => $day)
            @php
                $isToday  = $day['date']->isSameDay($today);
                $cnt      = $day['sessions']->count();
            @endphp
            <button @click="activeDay = {{ $i }}"
                    class="flex-shrink-0 relative flex flex-col items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 min-w-[48px]"
                    :class="activeDay === {{ $i }}
                        ? 'text-white shadow-lg ring-2 ring-white/30'
                        : '{{ $isToday ? 'bg-blue-50 text-blue-600 border border-blue-200' : 'bg-white text-gray-600 border border-gray-200' }}'"
                    :style="activeDay === {{ $i }} ? 'background:linear-gradient(135deg,{{ $isToday ? '#3b82f6,#2563eb' : '#374151,#1f2937' }})' : ''">
                <span>{{ $dayShort[$i] }}</span>
                <span class="text-[11px] font-bold mt-0.5">{{ $day['date']->format('d') }}</span>
                @if($isToday && true)
                    <span class="absolute -bottom-0.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-blue-500"
                          x-show="activeDay !== {{ $i }}"></span>
                @endif
                @if($cnt > 0)
                    <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full text-white text-[9px] font-bold flex items-center justify-center leading-none"
                          style="background:linear-gradient(135deg,#6366f1,#4f46e5);">{{ $cnt }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Day content panels --}}
    @foreach($days as $i => $day)
        <div x-show="activeDay === {{ $i }}" class="space-y-2">

            @forelse($day['sessions'] as $session)
                @php
                    $g            = $session->group;
                    $lvColor      = $g ? \App\Models\Group::levelColor($g->level ?? '') : 'gray';
                    $lvBorderCls  = $lvBorder[$lvColor] ?? 'border-l-gray-300';
                    $endTime      = $session->scheduled_at->copy()->addMinutes($session->duration_min ?? 90);
                    $isRattrapage = in_array($session->type, ['compensation','makeup']);
                    $isIntro      = $session->type === 'intro';
                    $missingRoom  = !($session->classroom_id ?? $g?->classroom_id ?? $centerDefaultClsId) && in_array($session->status, ['scheduled','conducted']);
                    $needsAtt     = $session->status === 'conducted' && $session->student_attendances_count === 0;
                    $studentCnt   = $g->active_students_count ?? 0;

                    $cardCls = match(true) {
                        $session->status === 'cancelled' => 'bg-gray-50 border border-gray-200 opacity-40',
                        $session->status === 'skipped'   => 'bg-gray-50 border border-dashed border-gray-300 opacity-55',
                        $isRattrapage                    => 'bg-amber-50 border border-dashed border-amber-300 border-l-[3px] border-l-amber-400 shadow-sm',
                        $isIntro                         => 'bg-violet-50 border border-violet-200 border-l-[3px] border-l-violet-400 shadow-sm',
                        $session->status === 'conducted' => 'bg-white border border-gray-100 border-l-[3px] border-l-emerald-400 shadow-sm',
                        default                          => 'bg-white border border-gray-100 border-l-[3px] '.$lvBorderCls.' shadow-sm',
                    };
                @endphp

                @php
                    $slotClsId = null;
                    if ($g && $g->schedule) {
                        $sessionDayKey = $session->scheduled_at->format('D');
                        $sessionTime   = $session->scheduled_at->format('H:i');
                        foreach ($g->schedule as $sl) {
                            if (($sl['day'] ?? '') === $sessionDayKey && ($sl['time'] ?? '') === $sessionTime) {
                                $slotClsId = ($sl['classroom_id'] ?? null) ?: null;
                                break;
                            }
                        }
                    }
                    $inheritedClsId   = $slotClsId ?? $g?->classroom_id ?? $centerDefaultClsId;
                    $effectiveClsId   = $session->classroom_id ?? $inheritedClsId;
                    $isOverride       = $session->classroom_id !== null && $session->classroom_id !== $inheritedClsId;
                    $clsSource        = $isOverride ? null
                                      : ($slotClsId          ? 'horaire'
                                      : ($g?->classroom_id   ? 'groupe'
                                      : ($centerDefaultClsId ? 'centre' : null)));
                    $sessionConflicts = $conflicts[$session->id] ?? [];
                    $hasConflict      = count($sessionConflicts) > 0;
                @endphp

                <div class="rounded-xl {{ $cardCls }}"
                     x-data="{ selectedId: @js($effectiveClsId), hasOverride: @js($isOverride), rescheduleOpen: false }">

                    <div class="flex items-stretch">
                        {{-- Time block --}}
                        <div class="flex flex-col items-center justify-center px-3 py-3 min-w-[68px] border-r border-gray-100">
                            <span class="font-bold text-sm text-gray-900 tabular-nums leading-tight">
                                {{ $session->scheduled_at->format('H:i') }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $endTime->format('H:i') }}</span>
                        </div>

                        {{-- Main info --}}
                        <div class="flex-1 px-3 py-2.5 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                {{-- Group + level --}}
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if($g)
                                        <a href="{{ route('groups.show', $g) }}"
                                           class="font-bold text-sm text-{{ $lvColor }}-600 hover:underline flex items-center gap-1">
                                            @if($g->type === 'language')
                                                {!! \App\Models\Group::langFlag($g->language ?? '') !!}
                                            @endif
                                            <span>{{ $g->code }}</span>
                                        </a>
                                        @if($g->level)
                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full
                                                         bg-{{ $lvColor }}-100 text-{{ $lvColor }}-700">{{ $g->level }}</span>
                                        @endif
                                    @else
                                        <span class="text-sm text-gray-400">—</span>
                                    @endif
                                </div>
                                {{-- Type + status badges --}}
                                <div class="flex items-center gap-1 flex-shrink-0">
                                    @if($isRattrapage)
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-200 text-amber-800">Rattrap.</span>
                                    @elseif($isIntro)
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-violet-200 text-violet-800">Intro</span>
                                    @endif
                                    @if($session->status === 'conducted')
                                        <span class="badge badge-green text-xs">✓ Tenue</span>
                                    @elseif($session->status === 'skipped')
                                        <span class="badge badge-red text-xs">Sautée</span>
                                    @elseif($session->status === 'cancelled')
                                        <span class="badge badge-yellow text-xs">Annulée</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Teacher + students --}}
                            <div class="flex items-center gap-3 mt-1 text-xs text-gray-500">
                                <span>{{ $g?->teacher?->full_name ?? '—' }}</span>
                                <span class="flex items-center gap-0.5">
                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    {{ $studentCnt }}
                                </span>
                            </div>

                            {{-- Classroom + conflict warnings --}}
                            <div class="mt-1.5 space-y-1">
                                @if($isTeacherRole)
                                    @if($effectiveClsId)
                                        <span class="text-xs text-gray-500">🏫 {{ $classrooms->firstWhere('id', $effectiveClsId)?->name }}</span>
                                    @endif
                                @else
                                    <div class="flex items-center gap-1">
                                        <select x-model="selectedId"
                                                @change="hasOverride = true; saveClassroom({{ $session->id }}, selectedId)"
                                                class="flex-1 min-w-0 text-xs rounded-lg border py-1 px-2 focus:outline-none focus:ring-1 focus:ring-blue-400 bg-white transition-colors
                                                       {{ $hasConflict
                                                          ? 'border-red-300 text-red-700 bg-red-50'
                                                          : ($effectiveClsId ? 'border-gray-200 text-gray-600' : 'border-orange-200 text-orange-500 bg-orange-50') }}">
                                            <option value="">— aucune —</option>
                                            @foreach($classrooms->where('is_active', true) as $cls)
                                                <option value="{{ $cls->id }}">
                                                    {{ $cls->name }} ({{ $cls->capacity }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @if($isOverride)
                                            <button title="Revenir à l'horaire ({{ $classrooms->firstWhere('id', $inheritedClsId)?->name ?? '—' }})"
                                                    @click="selectedId = @js($inheritedClsId); hasOverride = false; saveClassroom({{ $session->id }}, @js($inheritedClsId))"
                                                    class="flex-shrink-0 text-xs text-gray-300 hover:text-red-400 px-1 transition-colors">↺</button>
                                        @endif
                                    </div>
                                    @if($clsSource)
                                        <span class="text-[10px] text-gray-300">↑ {{ $clsSource }}</span>
                                    @endif
                                @endif

                                {{-- Conflict badges --}}
                                @foreach($sessionConflicts as $c)
                                    <div class="flex items-center gap-1 text-xs font-semibold
                                                {{ $c['type'] === 'double'    ? 'text-red-600' :
                                                   ($c['type'] === 'capacity' ? 'text-orange-600' : 'text-amber-600') }}">
                                        <span>{{ $c['type'] === 'double' ? '⚠' : ($c['type'] === 'capacity' ? '👥' : '🏫') }}</span>
                                        <span>{{ $c['text'] }}</span>
                                    </div>
                                @endforeach

                                @if($needsAtt)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-600 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                        ⚠ Présences manquantes
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Action column --}}
                        <div class="flex flex-col items-center justify-center gap-1.5 px-2.5 border-l border-gray-100 flex-shrink-0">
                            @if($session->status === 'scheduled')
                                @unless($isTeacherRole)
                                <form method="POST" action="{{ route('sessions.skip', $session) }}"
                                      x-data
                                      @submit.prevent="if(confirm('Marquer cette séance comme sautée ?')) $el.submit()">
                                    @csrf
                                    <button type="submit"
                                            class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-100 font-bold text-sm flex items-center justify-center transition-colors"
                                            title="Sauté">✕</button>
                                </form>
                                @endunless
                            @elseif($session->status === 'conducted')
                                <a href="{{ route('attendance.session', $session) }}"
                                   class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-semibold transition-colors
                                          {{ $needsAtt ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                    📋
                                </a>
                            @elseif($session->status === 'skipped')
                                @unless($isTeacherRole)
                                <button @click="rescheduleOpen = !rescheduleOpen"
                                        class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 flex items-center justify-center text-sm transition-colors">
                                    ↷
                                </button>
                                @endunless
                            @endif
                        </div>
                    </div>

                    {{-- Reschedule expand --}}
                    <div x-show="rescheduleOpen"
                         class="border-t border-blue-100 bg-blue-50 px-3 py-3 rounded-b-xl">
                        <form method="POST" action="{{ route('sessions.reschedule', $session) }}"
                              class="flex flex-wrap gap-2 items-end">
                            @csrf @method('PATCH')
                            <div>
                                <label class="form-label text-xs">Nouvelle date et heure</label>
                                <input type="datetime-local" name="scheduled_at"
                                       value="{{ $session->scheduled_at->format('Y-m-d\TH:i') }}"
                                       class="form-input text-sm">
                            </div>
                            <div>
                                <label class="form-label text-xs">Salle (opt.)</label>
                                <select name="classroom_id" class="form-select text-sm">
                                    <option value="">— Défaut groupe —</option>
                                    @foreach($classrooms->where('is_active', true) as $cls)
                                        <option value="{{ $cls->id }}" @selected($session->classroom_id == $cls->id)>
                                            {{ $cls->name }} ({{ $cls->capacity }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn-primary btn-sm">Confirmer</button>
                            <button type="button" @click="rescheduleOpen = false" class="btn-secondary btn-sm">✕</button>
                        </form>
                    </div>
                </div>

            @empty
                <div class="text-center text-gray-400 italic py-8 text-sm bg-white border border-gray-100 rounded-xl">
                    Aucune séance ce jour.
                </div>
            @endforelse
        </div>
    @endforeach
</div>

{{-- ══ SKIPPED SESSIONS NEEDING MAKEUP ══ --}}
@if($skippedPending->isNotEmpty())
<div class="mb-6 card overflow-hidden">
    {{-- Red accent bar --}}
    <div class="h-1" style="background:linear-gradient(90deg,#ef4444,#dc2626);"></div>
    <div class="px-4 py-3 flex items-center gap-2.5" style="background:linear-gradient(90deg,#fef2f2,#fff5f5);">
        <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0" style="background:linear-gradient(135deg,#ef4444,#dc2626);">
            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <p class="font-semibold text-red-700 text-sm">{{ $skippedPending->count() }} séance(s) sautée(s) à rattraper</p>
            <p class="text-xs text-red-400">Ces séances nécessitent un rattrapage planifié</p>
        </div>
    </div>
    <div class="divide-y divide-gray-50">
        @foreach($skippedPending as $sk)
            @php $skGroup = $sk->group; @endphp
            <div class="flex items-center justify-between px-4 py-3 bg-white hover:bg-red-50/20 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="badge-red shrink-0 text-xs">{{ $skGroup?->code ?? '—' }}</span>
                    <span class="text-xs text-gray-600 shrink-0">
                        {{ $sk->scheduled_at->translatedFormat('D d M Y') }}
                        · {{ $sk->scheduled_at->format('H:i') }}
                    </span>
                    @if($skGroup?->teacher)
                        <span class="text-xs text-gray-400 truncate hidden sm:block">{{ $skGroup->teacher->full_name }}</span>
                    @endif
                </div>
                @unless($isTeacherRole)
                <a href="{{ route('sessions.create', ['group_id' => $skGroup?->id, 'compensates' => $sk->id]) }}"
                   class="btn-primary btn-xs shrink-0 ml-3">
                    + Planifier rattrapage
                </a>
                @endunless
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Empty week --}}
@if(collect($days)->every(fn($d) => $d['sessions']->isEmpty()))
    <div class="card text-center py-14 mb-6">
        <div class="empty-state-icon mx-auto mb-4">
            <svg class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <p class="font-semibold text-gray-700">Aucune séance cette semaine.</p>
        <p class="text-sm text-gray-400 mt-1 max-w-sm mx-auto">
            Les séances sont générées automatiquement depuis les horaires récurrents des groupes actifs.
        </p>
    </div>
@endif

{{-- ══ ADVANCED: Bulk generate (collapsed) ══ --}}
<div class="card" x-data="{ open: false }">
    <button type="button" @click="open = !open"
            class="w-full flex items-center justify-between px-4 py-3 text-sm text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-2xl transition-colors">
        <span class="flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Planifier à l'avance (avancé)
        </span>
        <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''"
             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>
    <div x-show="open" class="border-t border-gray-100 px-4 py-4">
        <p class="text-xs text-gray-400 mb-3">
            Séances courantes et passées créées automatiquement depuis les horaires récurrents.
            Utilisez ceci uniquement pour planifier plusieurs semaines à l'avance.
        </p>
        <form method="POST" class="flex flex-wrap gap-3 items-end"
              x-data="{ groupId: '' }"
              :action="groupId ? `/groups/${groupId}/generate-sessions` : '#'">
            @csrf
            <div>
                <label class="form-label">Groupe</label>
                <select name="group_id" x-model="groupId" class="form-select" required>
                    <option value="">Choisir un groupe…</option>
                    @foreach($groups as $g)
                        @php $slots = $g->schedule ? count($g->schedule) : 0; @endphp
                        <option value="{{ $g->id }}" @disabled(!$slots)>
                            {{ $g->code }}{{ $slots ? ' — '.$slots.' créneau(x)' : ' — pas d\'horaire' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">À partir du</label>
                <input type="date" name="from" class="form-input"
                       value="{{ now()->addWeeks(2)->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString() }}" required>
            </div>
            <div>
                <label class="form-label">Semaines</label>
                <input type="number" name="weeks" class="form-input w-20" value="8" min="1" max="52" required>
            </div>
            <button type="submit" class="btn-secondary btn-sm" :disabled="!groupId">Générer</button>
        </form>
    </div>
</div>

<script>
function saveClassroom(sessionId, classroomId) {
    fetch(`/sessions/${sessionId}/classroom`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ classroom_id: classroomId || null }),
    }).then(() => location.reload());
}
</script>
</x-layouts.app>
