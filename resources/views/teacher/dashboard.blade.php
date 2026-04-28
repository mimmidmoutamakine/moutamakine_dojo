<x-layouts.app title="Mon espace">
@php
    $dayLabelsLong = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
    $statusBadge = [
        'scheduled' => 'bg-gray-100 text-gray-600',
        'conducted' => 'bg-emerald-100 text-emerald-700',
        'skipped'   => 'bg-red-100 text-red-600',
        'cancelled' => 'bg-gray-100 text-gray-400',
    ];
    $statusLabel = [
        'scheduled' => 'Planifiée',
        'conducted' => 'Tenue',
        'skipped'   => 'Sautée',
        'cancelled' => 'Annulée',
    ];
@endphp

{{-- Header --}}
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Bonjour, {{ auth()->user()->name }}</h1>
    <p class="text-sm text-gray-500 mt-0.5">{{ $today->translatedFormat('l d F Y') }}</p>
</div>

{{-- Stats row --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
    <div class="bg-blue-50 border border-blue-100/60 rounded-xl px-4 py-3 shadow-sm">
        <p class="text-2xl font-bold text-blue-700">{{ $stats['today_count'] }}</p>
        <p class="text-xs text-blue-400 mt-0.5">Séances aujourd'hui</p>
    </div>
    <div class="bg-indigo-50 border border-indigo-100/60 rounded-xl px-4 py-3 shadow-sm">
        <p class="text-2xl font-bold text-indigo-700">{{ $stats['week_count'] }}</p>
        <p class="text-xs text-indigo-400 mt-0.5">Cette semaine</p>
    </div>
    <div class="bg-emerald-50 border border-emerald-100/60 rounded-xl px-4 py-3 shadow-sm">
        <p class="text-2xl font-bold text-emerald-600">{{ $stats['this_month_conducted'] }}</p>
        <p class="text-xs text-emerald-400 mt-0.5">Tenues ce mois</p>
    </div>
    <div class="{{ $stats['this_month_skipped'] > 0 ? 'bg-red-50 border-red-100/60' : 'bg-gray-50 border-gray-100/60' }} border rounded-xl px-4 py-3 shadow-sm">
        <p class="text-2xl font-bold {{ $stats['this_month_skipped'] > 0 ? 'text-red-500' : 'text-gray-300' }}">
            {{ $stats['this_month_skipped'] }}
        </p>
        <p class="text-xs {{ $stats['this_month_skipped'] > 0 ? 'text-red-400' : 'text-gray-400' }} mt-0.5">Sautées ce mois</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- ── TODAY'S SESSIONS ── --}}
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-semibold text-gray-800">Séances du jour</h2>
                <a href="{{ route('schedule.index') }}" class="text-xs text-blue-600 hover:text-blue-700 font-medium">
                    Voir le planning →
                </a>
            </div>

            @forelse($todaySessions as $session)
                @php
                    $endTime    = $session->scheduled_at->copy()->addMinutes($session->duration_min ?? 90);
                    $studentCnt = $session->group->activeStudents->count();
                    $attCnt     = $session->studentAttendances->count();
                    $needsAtt   = $session->status === 'conducted' && $attCnt === 0;
                @endphp
                <div class="px-5 py-4 border-b border-gray-50 last:border-0" x-data="{ notesOpen: false }">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-4">
                            {{-- Time --}}
                            <div class="text-center min-w-[52px] flex-shrink-0">
                                <p class="text-lg font-bold text-gray-900 tabular-nums leading-tight">{{ $session->scheduled_at->format('H:i') }}</p>
                                <p class="text-xs text-gray-400">{{ $endTime->format('H:i') }}</p>
                            </div>

                            {{-- Info --}}
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-gray-900">{{ $session->group->code }}</span>
                                    @if($session->group->level)
                                        <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700">{{ $session->group->level }}</span>
                                    @endif
                                    <span class="text-xs px-2 py-0.5 rounded-full font-semibold {{ $statusBadge[$session->status] ?? 'bg-gray-100 text-gray-500' }}">
                                        {{ $statusLabel[$session->status] ?? $session->status }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-3 mt-1 text-xs text-gray-500">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        {{ $studentCnt }} étudiants
                                    </span>
                                    @if($session->classroom)
                                        <span class="flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                            </svg>
                                            {{ $session->classroom }}
                                        </span>
                                    @endif
                                    @if($session->topic)
                                        <span class="italic text-gray-400 truncate max-w-[180px]">{{ $session->topic }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            @if($session->status === 'conducted')
                                <a href="{{ route('attendance.session', $session) }}"
                                   class="btn-xs {{ $needsAtt ? 'bg-amber-100 text-amber-700 border border-amber-200 hover:bg-amber-200' : 'btn-secondary' }}">
                                    {{ $needsAtt ? '📋 Présences !' : '📋 Présences' }}
                                </a>
                                <button @click="notesOpen = !notesOpen"
                                        class="btn-xs btn-secondary"
                                        :class="notesOpen ? 'bg-blue-50 text-blue-600' : ''">
                                    ✏ Notes
                                </button>
                            @elseif($session->status === 'scheduled')
                                <a href="{{ route('attendance.session', $session) }}"
                                   class="btn-xs btn-primary">
                                    Commencer →
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Notes form (expands) --}}
                    <div x-show="notesOpen" x-transition class="mt-3 pt-3 border-t border-gray-100">
                        <form method="POST" action="{{ route('teacher.notes', $session) }}" class="space-y-2.5">
                            @csrf @method('PATCH')
                            <div>
                                <label class="form-label text-xs">Sujet du cours</label>
                                <input type="text" name="topic"
                                       value="{{ $session->topic }}"
                                       placeholder="Ex: Les articles définis et indéfinis, Unité 3…"
                                       class="form-input text-sm">
                            </div>
                            <div>
                                <label class="form-label text-xs">Notes / Devoirs</label>
                                <textarea name="notes" rows="3"
                                          placeholder="Observations sur le cours, devoirs donnés aux étudiants…"
                                          class="form-input text-sm resize-none">{{ $session->notes }}</textarea>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="btn-primary btn-xs">Enregistrer</button>
                                <button type="button" @click="notesOpen = false" class="btn-secondary btn-xs">Fermer</button>
                            </div>
                        </form>
                    </div>
                </div>

            @empty
                <div class="px-5 py-10 text-center">
                    <p class="text-3xl mb-2">☕</p>
                    <p class="font-medium text-gray-700">Aucune séance aujourd'hui.</p>
                    <p class="text-sm text-gray-400 mt-1">Profitez-en pour préparer vos prochains cours.</p>
                </div>
            @endforelse
        </div>

        {{-- ── THIS WEEK ── --}}
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100">
                <h2 class="font-semibold text-gray-800">Cette semaine
                    <span class="text-xs font-normal text-gray-400 ml-1">
                        {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M') }}
                    </span>
                </h2>
            </div>
            <div class="divide-y divide-gray-50">
                @for($i = 0; $i < 7; $i++)
                    @php
                        $daySessions = $weekSessions[$i] ?? collect();
                        $dayDate     = $weekStart->copy()->addDays($i);
                        $isToday     = $dayDate->isSameDay($today);
                    @endphp
                    @if($daySessions->isNotEmpty() || $isToday)
                        <div class="flex items-start gap-4 px-5 py-3 {{ $isToday ? 'bg-blue-50/40' : '' }}">
                            <div class="min-w-[60px] text-right">
                                <p class="text-xs font-semibold {{ $isToday ? 'text-blue-600' : 'text-gray-500' }} uppercase">{{ $dayLabels[$i] }}</p>
                                <p class="text-lg font-bold {{ $isToday ? 'text-blue-700' : 'text-gray-700' }} leading-tight">{{ $dayDate->format('d') }}</p>
                            </div>
                            <div class="flex-1 space-y-1 pt-0.5">
                                @forelse($daySessions as $s)
                                    @php $et = $s->scheduled_at->copy()->addMinutes($s->duration_min ?? 90); @endphp
                                    <div class="flex items-center gap-2 text-sm">
                                        <span class="font-medium text-gray-700 tabular-nums text-xs">
                                            {{ $s->scheduled_at->format('H:i') }}–{{ $et->format('H:i') }}
                                        </span>
                                        <span class="font-semibold text-gray-900">{{ $s->group->code }}</span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded-full font-semibold {{ $statusBadge[$s->status] ?? '' }}">
                                            {{ $statusLabel[$s->status] ?? '' }}
                                        </span>
                                        @if($s->status === 'conducted' && $s->studentAttendances->count() === 0)
                                            <a href="{{ route('attendance.session', $s) }}"
                                               class="text-[10px] font-bold text-amber-600 hover:underline">📋 !</a>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-300 italic">Aucune séance</p>
                                @endforelse
                            </div>
                        </div>
                    @endif
                @endfor
            </div>
        </div>
    </div>

    {{-- ── RIGHT COLUMN ── --}}
    <div class="space-y-5">

        {{-- Notes pending --}}
        @if($needsNotes->isNotEmpty())
            <div class="bg-amber-50 border border-amber-200 rounded-xl overflow-hidden">
                <div class="px-4 py-3 border-b border-amber-200">
                    <h3 class="text-sm font-semibold text-amber-800">📝 Notes de cours manquantes</h3>
                    <p class="text-xs text-amber-600 mt-0.5">{{ $needsNotes->count() }} séance(s) tenue(s) sans notes.</p>
                </div>
                <div class="divide-y divide-amber-100">
                    @foreach($needsNotes as $ns)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2" x-data="{ open: false }">
                            <div>
                                <p class="text-sm font-semibold text-gray-800">{{ $ns->group->code ?? '—' }}</p>
                                <p class="text-xs text-gray-500">{{ $ns->conducted_at?->translatedFormat('d M') ?? $ns->scheduled_at->translatedFormat('d M') }}</p>
                            </div>
                            <button @click="open = !open"
                                    class="btn-xs bg-amber-100 text-amber-700 hover:bg-amber-200 border border-amber-200 flex-shrink-0">
                                ✏ Remplir
                            </button>
                            <div x-show="open" x-transition
                                 class="absolute z-10 bg-white border border-gray-200 rounded-xl shadow-lg p-4 mt-2 w-80"
                                 style="display:none">
                                <form method="POST" action="{{ route('teacher.notes', $ns) }}" class="space-y-2">
                                    @csrf @method('PATCH')
                                    <input type="text" name="topic" value="{{ $ns->topic }}"
                                           placeholder="Sujet du cours…"
                                           class="form-input text-sm w-full">
                                    <textarea name="notes" rows="3" placeholder="Notes / devoirs…"
                                              class="form-input text-sm w-full resize-none">{{ $ns->notes }}</textarea>
                                    <div class="flex gap-2">
                                        <button type="submit" class="btn-primary btn-xs">Sauvegarder</button>
                                        <button type="button" @click="open = false" class="btn-secondary btn-xs">✕</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Quick links --}}
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 space-y-2">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Accès rapide</h3>

            <a href="{{ route('schedule.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-gray-50 transition-colors group">
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:bg-blue-200 transition-colors">
                    <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-800">Planning</p>
                    <p class="text-xs text-gray-400">Vue hebdomadaire</p>
                </div>
                <svg class="w-4 h-4 text-gray-300 ml-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('attendance.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-gray-50 transition-colors group">
                <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:bg-emerald-200 transition-colors">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-800">Présences</p>
                    <p class="text-xs text-gray-400">Marquer les présences</p>
                </div>
                <svg class="w-4 h-4 text-gray-300 ml-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            @if($teacher)
                <a href="{{ route('teachers.show', $teacher) }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-gray-50 transition-colors group">
                    <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:bg-purple-200 transition-colors">
                        <svg class="w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-800">Mon profil</p>
                        <p class="text-xs text-gray-400">{{ $teacher->full_name }}</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-300 ml-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @endif
        </div>
    </div>
</div>

</x-layouts.app>
