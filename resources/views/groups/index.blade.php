<x-layouts.app title="Groupes">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Groupes</h1>
            <p class="page-subtitle">{{ $stats['active'] }} actifs · {{ $stats['total'] }} total</p>
        </div>
        <a href="{{ route('groups.create') }}" class="btn-primary btn-sm">+ Créer groupe</a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-4 gap-3">
        @php
            $gc = [
                ['l'=>'Total',  'v'=>$stats['total'],  'c'=>'text-gray-700',    'bg'=>'bg-gray-50'],
                ['l'=>'Actifs', 'v'=>$stats['active'], 'c'=>'text-emerald-600', 'bg'=>'bg-emerald-50'],
                ['l'=>'Intro',  'v'=>$stats['intro'],  'c'=>'text-indigo-600',  'bg'=>'bg-indigo-50'],
                ['l'=>'Futurs', 'v'=>$stats['future'], 'c'=>'text-blue-600',    'bg'=>'bg-blue-50'],
            ];
        @endphp
        @foreach($gc as $g)
            <div class="stats-strip-item {{ $g['bg'] }} border border-gray-100/50">
                <div class="stats-strip-value {{ $g['c'] }}">{{ $g['v'] }}</div>
                <div class="stats-strip-label">{{ $g['l'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="text" name="search" value="{{ request('search') }}" class="form-input w-48" placeholder="Code groupe…">
        <select name="status" class="form-select w-36">
            <option value="">Tous statuts</option>
            @foreach(['future'=>'Futur','intro'=>'Intro','active'=>'Actif','paused'=>'Pause','completed'=>'Terminé'] as $v=>$l)
                <option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>
            @endforeach
        </select>
        <select name="language" class="form-select w-36">
            <option value="">Toutes langues</option>
            @foreach(['DE'=>'Allemand','FR'=>'Français','EN'=>'Anglais','AR'=>'Arabe','ES'=>'Espagnol','IT'=>'Italien'] as $code=>$name)
                <option value="{{ $code }}" @selected(request('language')===$code)>{{ $code }} — {{ $name }}</option>
            @endforeach
        </select>
        <select name="teacher_id" class="form-select w-44">
            <option value="">Tous profs</option>
            @foreach($teachers as $t)
                <option value="{{ $t->id }}" @selected(request('teacher_id')==$t->id)>{{ $t->full_name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('groups.index') }}" class="btn-secondary btn-sm">Reset</a>
    </form>

    {{-- Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 stagger">
        @forelse($groups as $group)
            @php
                $statusColors  = ['future'=>'gray','intro'=>'indigo','active'=>'green','paused'=>'yellow','completed'=>'blue','cancelled'=>'red'];
                $sc            = $statusColors[$group->status] ?? 'gray';
                $langGradients = [
                    'DE' => 'linear-gradient(90deg,#1d4ed8,#3b82f6)',
                    'FR' => 'linear-gradient(90deg,#dc2626,#3b82f6)',
                    'EN' => 'linear-gradient(90deg,#1d4ed8,#dc2626)',
                    'AR' => 'linear-gradient(90deg,#15803d,#dc2626)',
                    'ES' => 'linear-gradient(90deg,#ca8a04,#dc2626)',
                    'IT' => 'linear-gradient(90deg,#15803d,#dc2626)',
                ];
                $accentGrad = $langGradients[$group->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)';
                $pct = $group->planned_threshold > 0 ? min(100, $group->active_students_count / $group->planned_threshold * 100) : 0;
                $fillGrad = $pct >= 100 ? 'linear-gradient(90deg,#10b981,#059669)' : 'linear-gradient(90deg,#3b82f6,#6366f1)';
            @endphp
            <div class="card hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 flex flex-col">
                {{-- Language accent bar --}}
                <div class="h-1 w-full rounded-t-2xl flex-shrink-0" style="background: {{ $accentGrad }};"></div>

                <div class="p-4 flex flex-col flex-1">
                    <div class="flex items-start justify-between mb-3">
                        <div class="min-w-0">
                            <a href="{{ route('groups.show', $group) }}"
                               class="text-base font-bold text-gray-900 hover:text-blue-600 block truncate">
                                {{ $group->code }}
                            </a>
                            @if($group->type === 'language')
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="leading-none">{!! \App\Models\Group::langFlag($group->language ?? '') !!}</span>
                                    <span class="text-xs text-gray-500 font-medium">{{ $group->language }}</span>
                                    @if($group->level)
                                        @php $lc = \App\Models\Group::levelColor($group->level); @endphp
                                        <span class="text-xs font-bold text-{{ $lc }}-600 tracking-wide border border-{{ $lc }}-200 bg-{{ $lc }}-50 rounded px-1">{{ $group->level }}</span>
                                    @endif
                                </div>
                            @else
                                <p class="text-xs text-purple-600 font-medium mt-1 truncate">
                                    💻 {{ $group->course_name ?? '—' }}
                                </p>
                            @endif
                        </div>
                        <span class="badge badge-{{ $sc }} flex-shrink-0 ml-2">{{ ucfirst($group->status) }}</span>
                    </div>

                    <div class="space-y-1.5 mb-4 flex-1">
                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="truncate">{{ $group->teacher?->full_name ?? 'Pas de prof' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                            <span>
                                <span class="{{ $pct >= 100 ? 'text-emerald-600 font-semibold' : 'text-gray-700 font-medium' }}">{{ $group->active_students_count }}</span>
                                <span class="text-gray-400">/ {{ $group->planned_threshold }}</span>
                            </span>
                        </div>
                        @if($group->monthly_price)
                            <div class="flex items-center gap-2 text-xs text-gray-500">
                                <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                                <span class="font-medium text-gray-700">{{ number_format($group->monthly_price,0) }} <span class="font-normal text-gray-400">Dh/mois</span></span>
                            </div>
                        @endif
                        @if($group->launch_date)
                            <div class="flex items-center gap-2 text-xs text-gray-500">
                                <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $group->launch_date->format('d/m/Y') }}</span>
                            </div>
                        @endif
                    </div>

                    {{-- Student progress bar --}}
                    <div class="w-full bg-gray-100 rounded-full h-1.5 mb-3 overflow-hidden">
                        <div class="h-1.5 rounded-full transition-all duration-500" style="width:{{ $pct }}%; background: {{ $fillGrad }};"></div>
                    </div>

                    <div class="flex gap-2 items-center">
                        <a href="{{ route('groups.show', $group) }}" class="btn-secondary btn-sm flex-1 justify-center text-xs">Voir →</a>
                        @if(in_array($group->status, ['future','intro']))
                            <form method="POST" action="{{ route('groups.launch', $group) }}">
                                @csrf
                                <button type="submit" class="btn-success btn-sm text-xs">Lancer</button>
                            </form>
                        @endif
                        @if($group->skipped_count > 0)
                            <span class="badge-orange" title="Séances à compenser">⚠ {{ $group->skipped_count }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <p class="text-sm font-medium text-gray-500">Aucun groupe trouvé</p>
                    <a href="{{ route('groups.create') }}" class="btn-primary btn-sm mt-4">+ Créer un groupe</a>
                </div>
            </div>
        @endforelse
    </div>

    @if($groups->hasPages())
        <div>{{ $groups->links() }}</div>
    @endif
</div>
</x-layouts.app>
