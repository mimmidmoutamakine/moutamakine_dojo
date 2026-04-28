<x-layouts.app title="Campagnes">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Campagnes</h1>
            <p class="page-subtitle">Suivi des campagnes de recrutement</p>
        </div>
        <a href="{{ route('campaigns.create') }}" class="btn-primary btn-sm">+ Nouvelle campagne</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 stagger">
        @forelse($campaigns as $campaign)
            @php
                $sc = ['open'=>'blue','active'=>'green','closed'=>'gray'][$campaign->status] ?? 'gray';
                $grads = ['open'=>'linear-gradient(135deg,#3b82f6,#2563eb)','active'=>'linear-gradient(135deg,#10b981,#059669)','closed'=>'linear-gradient(135deg,#6b7280,#4b5563)'];
                $grad = $grads[$campaign->status] ?? 'linear-gradient(135deg,#6366f1,#4f46e5)';
            @endphp
            <div class="card hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">
                <div class="h-1 w-full" style="background: {{ $grad }};"></div>
                <div class="p-4">
                    <div class="flex items-start gap-3 mb-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white text-sm font-bold shadow-sm flex-shrink-0"
                             style="background: {{ $grad }};">
                            {{ substr($campaign->name, 0, 2) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('campaigns.show', $campaign) }}"
                               class="font-bold text-gray-900 hover:text-blue-600 block truncate text-sm">
                                {{ $campaign->name }}
                            </a>
                            @if($campaign->group)
                                <a href="{{ route('groups.show', $campaign->group) }}"
                                   class="text-xs text-gray-400 hover:text-blue-600">
                                    {{ $campaign->group->code }}
                                </a>
                            @endif
                        </div>
                        <span class="badge badge-{{ $sc }} flex-shrink-0">{{ ucfirst($campaign->status) }}</span>
                    </div>

                    <div class="flex items-center gap-4 py-2.5 border-t border-b border-gray-50 mb-3">
                        <div class="text-center flex-1">
                            <p class="text-xl font-bold text-blue-600">{{ $campaign->entries_count }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">Leads</p>
                        </div>
                        @if($campaign->started_at)
                            <div class="text-center flex-1 border-l border-gray-100">
                                <p class="text-sm font-semibold text-gray-600">{{ $campaign->started_at->format('d/m/Y') }}</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Lancée</p>
                            </div>
                        @endif
                    </div>

                    <div class="flex gap-2">
                        <a href="{{ route('campaigns.show', $campaign) }}" class="btn-secondary btn-sm flex-1 justify-center text-xs">Voir →</a>
                        @if($campaign->status === 'open')
                            <form method="POST" action="{{ route('campaigns.launch', $campaign) }}">
                                @csrf
                                <button type="submit" class="btn-success btn-sm text-xs">Lancer</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <div class="card">
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </div>
                        <p class="text-sm font-medium text-gray-500">Aucune campagne</p>
                        <a href="{{ route('campaigns.create') }}" class="btn-primary btn-sm mt-4">+ Créer une campagne</a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if($campaigns->hasPages())
        <div>{{ $campaigns->links() }}</div>
    @endif
</div>
</x-layouts.app>
