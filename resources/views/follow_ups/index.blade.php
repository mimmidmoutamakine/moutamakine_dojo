<x-layouts.app title="À suivre">

@php
    $totalOpen = $open->count();
    $typeOrder = array_keys(\App\Models\StudentFollowUp::TYPES);
@endphp

<div class="space-y-5">

    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">À suivre</h1>
            <p class="page-subtitle">
                @if($totalOpen > 0)
                    <span class="text-rose-600 font-semibold">{{ $totalOpen }} situation{{ $totalOpen > 1 ? 's' : '' }} ouverte{{ $totalOpen > 1 ? 's' : '' }}</span>
                @else
                    <span class="text-emerald-600">Aucune situation ouverte ✓</span>
                @endif
            </p>
        </div>
    </div>

    {{-- Type filter chips --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('follow-ups.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors
                  {{ !$typeFilter ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-gray-600 border-gray-200 hover:border-gray-400' }}">
            Tous
            @if($totalOpen > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ !$typeFilter ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $totalOpen }}</span>
            @endif
        </a>
        @foreach($types as $key => $cfg)
            @php $n = $counts[$key] ?? 0; @endphp
            @if($n > 0 || $typeFilter === $key)
            <a href="{{ route('follow-ups.index', ['type' => $key]) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors
                      {{ $typeFilter === $key
                          ? \App\Models\StudentFollowUp::TYPE_BADGE_CLASSES[$key].' border-current'
                          : 'bg-white text-gray-600 border-gray-200 hover:border-gray-400' }}">
                {{ $cfg['emoji'] }} {{ $cfg['label'] }}
                @if($n > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $typeFilter === $key ? 'bg-black/10' : 'bg-gray-100 text-gray-600' }}">{{ $n }}</span>
                @endif
            </a>
            @endif
        @endforeach
    </div>

    {{-- Open cases --}}
    @if($open->isEmpty())
        <div class="card">
            <div class="empty-state py-16">
                <div class="empty-state-icon">
                    <svg class="w-10 h-10 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-sm font-medium text-gray-500">Tout est en ordre 👌</p>
                <p class="text-xs text-gray-400 mt-1">Aucune situation ouverte{{ $typeFilter ? ' pour ce filtre' : '' }}.</p>
            </div>
        </div>
    @else
        <div class="space-y-2">
            @foreach($open as $fu)
                @php
                    $cfg       = $fu->type_config;
                    $badgeCls  = $fu->badge_class;
                    $dotCls    = $fu->dot_class;
                    $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#ef4444,#dc2626)','linear-gradient(135deg,#6366f1,#4f46e5)'];
                    $avatarGrad = $avatarGrads[ord($fu->student->full_name[0] ?? 'A') % count($avatarGrads)];
                    $daysOpen   = $fu->created_at->diffInDays(now());
                @endphp
                <div class="card p-4 flex flex-col sm:flex-row sm:items-start gap-4"
                     x-data="{ resolveOpen: false, rx: 0, ry: 0 }">

                    {{-- Left: student info --}}
                    <div class="flex items-start gap-3 flex-1 min-w-0">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-sm font-bold flex-shrink-0 shadow-sm"
                             style="background: {{ $avatarGrad }};">
                            {{ substr($fu->student->full_name, 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('students.show', $fu->student) }}"
                                   class="font-semibold text-gray-900 hover:text-indigo-600 text-sm transition-colors">
                                    {{ $fu->student->full_name }}
                                </a>
                                @if($fu->student->group)
                                    <span class="text-xs text-blue-600 bg-blue-50 border border-blue-100 rounded px-1.5 py-0.5 font-medium">
                                        {{ $fu->student->group->code }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full border {{ $badgeCls }}">
                                    {{ $cfg['emoji'] }} {{ $cfg['label'] }}
                                </span>
                            </div>
                            @if($fu->note)
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $fu->note }}</p>
                            @endif
                            <div class="flex items-center gap-3 mt-1.5 text-[11px] text-gray-400">
                                <span>
                                    @if($daysOpen === 0) Aujourd'hui
                                    @elseif($daysOpen === 1) Hier
                                    @else Il y a {{ $daysOpen }}j
                                    @endif
                                </span>
                                <span>·</span>
                                <span>Signalé par <span class="font-medium text-gray-600">{{ $fu->creator->name }}</span></span>
                            </div>
                        </div>
                    </div>

                    {{-- Right: resolve action --}}
                    <div class="flex-shrink-0 flex items-start">
                        <div>
                            <button @click="const r=$el.getBoundingClientRect(); rx=r.right; ry=r.bottom+4; resolveOpen=!resolveOpen"
                                    type="button" class="btn-secondary btn-sm gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Résoudre
                            </button>
                            <template x-teleport="body">
                                <div x-show="resolveOpen" @click.outside="resolveOpen = false" x-transition
                                     :style="`position:fixed; right:${window.innerWidth - rx}px; top:${ry}px; z-index:9999;`"
                                     class="w-72 bg-white rounded-xl shadow-xl border border-gray-100 p-4 space-y-3">
                                    <p class="text-xs font-semibold text-gray-700">Marquer comme résolu</p>
                                    <form method="POST" action="{{ route('follow-ups.resolve', $fu) }}" class="space-y-2">
                                        @csrf @method('PATCH')
                                        <textarea name="resolution_note" rows="2"
                                                  placeholder="Note de résolution (optionnel)…"
                                                  class="form-input w-full text-xs resize-none"></textarea>
                                        <button type="submit"
                                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg px-3 py-1.5 transition-colors">
                                            ✓ Confirmer la résolution
                                        </button>
                                    </form>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Resolved (last 30) --}}
    @if($resolved->count() > 0)
        <div x-data="{ show: false }">
            <button @click="show = !show" type="button"
                    class="flex items-center gap-2 text-sm text-gray-400 hover:text-gray-600 transition-colors">
                <svg class="w-4 h-4 transition-transform duration-200" :class="show ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span>Historique résolu ({{ $resolved->count() }})</span>
            </button>

            <div x-show="show" x-transition class="mt-3 space-y-1.5">
                @foreach($resolved as $fu)
                    @php $cfg = $fu->type_config; $badgeCls = $fu->badge_class; @endphp
                    <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 flex flex-wrap items-center gap-3 opacity-70">
                        <a href="{{ route('students.show', $fu->student) }}"
                           class="text-sm font-medium text-gray-700 hover:text-indigo-600 transition-colors">
                            {{ $fu->student->full_name }}
                        </a>
                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded-full border {{ $badgeCls }}">
                            {{ $cfg['emoji'] }} {{ $cfg['label'] }}
                        </span>
                        @if($fu->resolution_note)
                            <span class="text-xs text-gray-500 italic">{{ $fu->resolution_note }}</span>
                        @endif
                        <span class="text-[11px] text-gray-400 ml-auto">
                            Résolu {{ $fu->resolved_at->diffForHumans() }}
                            @if($fu->resolver) par <span class="font-medium">{{ $fu->resolver->name }}</span> @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
</x-layouts.app>
