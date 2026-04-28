<x-layouts.app title="Séances — {{ $group->code }}">
<div class="space-y-5">

    @php
        $langGradients = ['DE'=>'linear-gradient(90deg,#1d4ed8,#3b82f6)','FR'=>'linear-gradient(90deg,#dc2626,#3b82f6)','EN'=>'linear-gradient(90deg,#1d4ed8,#dc2626)','AR'=>'linear-gradient(90deg,#15803d,#dc2626)','ES'=>'linear-gradient(90deg,#ca8a04,#dc2626)','IT'=>'linear-gradient(90deg,#15803d,#dc2626)'];
        $accentGrad = $langGradients[$group->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)';
        $conducted  = $sessions->where('status','conducted')->count();
        $skipped    = $sessions->where('status','skipped')->count();
        $scheduled  = $sessions->where('status','scheduled')->count();
    @endphp

    <div class="page-header">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white text-sm font-bold shadow-md"
                 style="background: {{ $accentGrad }};">
                {{ substr($group->code, 0, 2) }}
            </div>
            <div>
                <h1 class="page-title">Séances — {{ $group->code }}</h1>
                <p class="page-subtitle">{{ $sessions->count() }} séances au total</p>
            </div>
        </div>
        <a href="{{ route('groups.show', $group) }}" class="btn-secondary btn-sm">← Groupe</a>
    </div>

    {{-- Stats strip --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="stats-strip-item bg-emerald-50 border border-gray-100/50">
            <div class="stats-strip-value text-emerald-600">{{ $conducted }}</div>
            <div class="stats-strip-label">Tenues</div>
        </div>
        <div class="stats-strip-item bg-red-50 border border-gray-100/50">
            <div class="stats-strip-value text-red-500">{{ $skipped }}</div>
            <div class="stats-strip-label">Sautées</div>
        </div>
        <div class="stats-strip-item bg-gray-50 border border-gray-100/50">
            <div class="stats-strip-value text-gray-600">{{ $scheduled }}</div>
            <div class="stats-strip-label">Planifiées</div>
        </div>
    </div>

    <div class="card">
        <div class="divide-y divide-gray-50">
            @forelse($sessions as $session)
                @php
                    $sc = ['scheduled'=>'gray','conducted'=>'green','skipped'=>'red','cancelled'=>'yellow','compensated'=>'blue'][$session->status] ?? 'gray';
                    $dotColor = ['gray'=>'#9ca3af','green'=>'#10b981','red'=>'#ef4444','yellow'=>'#f59e0b','blue'=>'#3b82f6'][$sc] ?? '#9ca3af';
                @endphp
                <div class="px-5 py-3.5 flex items-center gap-4 hover:bg-gray-50/60 transition-colors">

                    {{-- Date --}}
                    <div class="flex-shrink-0 text-center w-12">
                        <p class="text-lg font-bold text-gray-900 leading-none">{{ $session->scheduled_at->format('d') }}</p>
                        <p class="text-[10px] text-gray-400 uppercase tracking-wide">{{ $session->scheduled_at->format('M') }}</p>
                        <p class="text-[10px] text-gray-400">{{ $session->scheduled_at->format('H:i') }}</p>
                    </div>

                    {{-- Status --}}
                    <span class="badge badge-{{ $sc }} flex-shrink-0">{{ ucfirst($session->status) }}</span>

                    {{-- Duration --}}
                    @if($session->duration_min)
                        <span class="text-xs text-gray-400 flex-shrink-0">{{ $session->duration_min }} min</span>
                    @endif

                    {{-- Compensated by --}}
                    @if($session->compensatedBy)
                        <span class="text-xs text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md flex-shrink-0">
                            ↩ {{ $session->compensatedBy->scheduled_at->format('d/m/Y') }}
                        </span>
                    @endif

                    {{-- Notes --}}
                    <p class="flex-1 text-xs text-gray-400 truncate">{{ $session->notes ?? '' }}</p>

                    {{-- Action --}}
                    <a href="{{ route('attendance.session', $session) }}"
                       class="btn-ghost btn-xs flex-shrink-0">Présences</a>
                </div>
            @empty
                <div class="py-12 text-center">
                    <div class="empty-state-icon mx-auto mb-3">
                        <svg class="w-7 h-7 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <p class="text-sm text-gray-400">Aucune séance planifiée</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
</x-layouts.app>
