<x-layouts.app title="Présences">
<div class="space-y-4">

    <div class="page-header">
        <div>
            <h1 class="page-title">Présences</h1>
            <p class="page-subtitle">{{ $sessions->total() }} séance(s)</p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" class="card p-3 sm:p-4">
        <div class="flex flex-col sm:flex-row gap-3 sm:items-end sm:flex-wrap">
            <div class="flex gap-2 items-end flex-1 min-w-0">
                <div class="flex-1 min-w-0">
                    <label class="form-label text-xs">Du</label>
                    <input type="date" name="date_from" value="{{ $dateFrom->format('Y-m-d') }}"
                           class="form-input w-full">
                </div>
                <div class="flex-1 min-w-0">
                    <label class="form-label text-xs">Au</label>
                    <input type="date" name="date_to" value="{{ $dateTo->format('Y-m-d') }}"
                           class="form-input w-full">
                </div>
            </div>
            <div class="flex gap-2 items-end">
                <div>
                    <label class="form-label text-xs">Groupe</label>
                    <select name="group_id" class="form-select">
                        <option value="">Tous les groupes</option>
                        @foreach($groups as $g)
                            <option value="{{ $g->id }}" @selected(request('group_id')==$g->id)>{{ $g->code }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-sm h-9">Filtrer</button>
                <a href="{{ route('attendance.index') }}" class="btn-secondary btn-sm h-9">Reset</a>
            </div>
        </div>
    </form>

    {{-- Session list --}}
    <div class="card divide-y divide-gray-50">
        @forelse($sessions as $session)
            @php
                $present = $session->studentAttendances->where('status','present')->count();
                $total   = $session->studentAttendances->count();
                $pct     = $total > 0 ? round($present / $total * 100) : 0;
                $sc      = ['scheduled'=>'gray','conducted'=>'green','skipped'=>'red','cancelled'=>'yellow'][$session->status] ?? 'gray';
                $langGradients = ['DE'=>'linear-gradient(90deg,#1d4ed8,#3b82f6)','FR'=>'linear-gradient(90deg,#dc2626,#3b82f6)','EN'=>'linear-gradient(90deg,#1d4ed8,#dc2626)','AR'=>'linear-gradient(90deg,#15803d,#dc2626)','ES'=>'linear-gradient(90deg,#ca8a04,#dc2626)','IT'=>'linear-gradient(90deg,#15803d,#dc2626)'];
                $grad = $langGradients[$session->group?->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)';
                $isToday = $session->scheduled_at->isToday();
            @endphp
            <div class="{{ $isToday ? 'bg-blue-50/40' : '' }} px-4 py-3 sm:px-5 hover:bg-gray-50/60 transition-colors">
                <div class="flex items-center gap-3">

                    {{-- Date block --}}
                    <div class="flex-shrink-0 text-center w-10">
                        <p class="text-base font-bold text-gray-900 leading-none">{{ $session->scheduled_at->format('d') }}</p>
                        <p class="text-[10px] text-gray-400 uppercase">{{ $session->scheduled_at->translatedFormat('M') }}</p>
                        <p class="text-[10px] text-gray-400">{{ $session->scheduled_at->format('H:i') }}</p>
                        @if($isToday)
                            <span class="text-[8px] font-bold text-blue-500 uppercase tracking-wide">Auj.</span>
                        @endif
                    </div>

                    {{-- Group + info --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if($session->group)
                                <a href="{{ route('groups.show', $session->group) }}"
                                   class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold text-white shadow-sm"
                                   style="background: {{ $grad }};">
                                    {{ $session->group->code }}
                                </a>
                            @endif
                            <span class="badge badge-{{ $sc }} text-[10px]">{{ ucfirst($session->status) }}</span>
                        </div>
                        <div class="flex items-center gap-3 mt-1">
                            <p class="text-xs text-gray-400 truncate">{{ $session->group?->teacher?->full_name ?? '—' }}</p>
                            @if($total > 0)
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <div class="w-16 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                        <div class="h-1.5 rounded-full {{ $pct >= 80 ? 'bg-emerald-400' : ($pct >= 50 ? 'bg-amber-400' : 'bg-red-400') }}"
                                             style="width:{{ $pct }}%"></div>
                                    </div>
                                    <span class="text-[10px] font-semibold {{ $pct >= 80 ? 'text-emerald-600' : ($pct >= 50 ? 'text-amber-500' : 'text-red-500') }}">
                                        {{ $present }}/{{ $total }}
                                    </span>
                                </div>
                            @else
                                <span class="text-[10px] text-gray-300 italic">Non saisi</span>
                            @endif
                        </div>
                    </div>

                    {{-- Action --}}
                    <a href="{{ route('attendance.session', $session) }}"
                       class="flex-shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors
                              {{ $total > 0
                                 ? 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                 : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm' }}">
                        @if($total > 0)
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Voir
                        @else
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Saisir
                        @endif
                    </a>
                </div>
            </div>
        @empty
            <div class="py-16 text-center">
                <div class="empty-state-icon mx-auto mb-3">
                    <svg class="w-7 h-7 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <p class="text-sm text-gray-400">Aucune séance sur cette période</p>
                <p class="text-xs text-gray-300 mt-1">Ajustez les dates ou vérifiez que des séances ont été générées.</p>
            </div>
        @endforelse
    </div>

    @if($sessions->hasPages())
        <div class="px-1">{{ $sessions->links() }}</div>
    @endif

</div>
</x-layouts.app>
