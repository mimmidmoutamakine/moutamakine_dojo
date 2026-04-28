<x-layouts.app title="{{ $campaign->name }}">
<div class="space-y-5" x-data="{ addLeadOpen: false }">

    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $campaign->name }}</h1>
            <p class="page-subtitle">
                Groupe : <a href="{{ route('groups.show', $campaign->group) }}" class="text-blue-600 hover:underline">{{ $campaign->group->code }}</a>
                · Prof : {{ $campaign->group->teacher?->full_name ?? '—' }}
            </p>
        </div>
        <div class="flex gap-2">
            @php $sc = ['open'=>'blue','active'=>'green','closed'=>'gray'][$campaign->status] ?? 'gray'; @endphp
            <span class="badge badge-{{ $sc }}">{{ ucfirst($campaign->status) }}</span>
            @if($campaign->status === 'open')
                <form method="POST" action="{{ route('campaigns.launch', $campaign) }}">
                    @csrf
                    <button type="submit" class="btn-success btn-sm">Lancer campagne</button>
                </form>
            @endif
            <button @click="addLeadOpen=true" class="btn-secondary btn-sm">+ Ajouter lead</button>
            <a href="{{ route('campaigns.index') }}" class="btn-secondary btn-sm">← Retour</a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-4 gap-3">
        @php
            $statBgs = ['bg-gray-50','bg-blue-50','bg-indigo-50','bg-emerald-50','bg-amber-50','bg-purple-50'];
            $statColors = ['text-gray-600','text-blue-600','text-indigo-600','text-emerald-600','text-amber-600','text-purple-600'];
            $i = 0;
        @endphp
        @foreach($statusCounts as $status => $label)
            @php $count = ($byStatus[$status] ?? collect())->count(); @endphp
            <div class="stats-strip-item {{ $statBgs[$i % count($statBgs)] }} border border-gray-100/50">
                <div class="stats-strip-value {{ $count > 0 ? $statColors[$i % count($statColors)] : 'text-gray-400' }}">{{ $count }}</div>
                <div class="stats-strip-label">{{ $label }}</div>
            </div>
            @php $i++; @endphp
        @endforeach
    </div>

    {{-- Leads table --}}
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-sm">Leads dans cette campagne ({{ $entries->count() }})</h3></div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Lead</th>
                        <th>Téléphone</th>
                        <th>Langue</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $avatarGrads = ['linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#ec4899,#db2777)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#10b981,#059669)'];
                            $ag = $avatarGrads[ord($entry->lead->full_name[0] ?? 'A') % count($avatarGrads)];
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-bold shadow-sm flex-shrink-0"
                                         style="background: {{ $ag }};">
                                        {{ substr($entry->lead->full_name, 0, 1) }}
                                    </div>
                                    <a href="{{ route('leads.show', $entry->lead) }}" class="font-medium text-sm hover:text-blue-600">{{ $entry->lead->full_name }}</a>
                                </div>
                            </td>
                            <td class="text-xs text-gray-500">{{ $entry->lead->phone }}</td>
                            <td>
                                @if($entry->lead->language_interest)
                                    <span class="badge-indigo">{{ $entry->lead->language_interest }}</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td x-data="{ open: false }">
                                <div class="relative">
                                    @php $color = \App\Models\Lead::statusColor($entry->status); @endphp
                                    <button @click="open=!open" class="badge badge-{{ $color }} cursor-pointer hover:opacity-80">
                                        {{ $entry->status }}
                                        <svg class="w-3 h-3 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="open" @click.outside="open=false"
                                         class="absolute top-full mt-1 left-0 bg-white border border-gray-200 rounded-xl shadow-xl z-20 py-1 w-40">
                                        @foreach($statusCounts as $sv => $sl)
                                            <form method="POST" action="{{ route('campaigns.entry.status', $entry) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $sv }}">
                                                <button type="submit"
                                                    class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 {{ $entry->status === $sv ? 'font-semibold text-blue-600' : 'text-gray-700' }}">
                                                    {{ $sl }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="flex gap-1">
                                    @if($entry->lead->whatsapp_number)
                                        <a href="{{ \App\Helpers\WhatsApp::leadFollowupUrl($entry->lead) }}" target="_blank" class="btn-whatsapp btn-xs">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        </a>
                                    @endif
                                    <a href="{{ route('leads.show', $entry->lead) }}" class="btn-ghost btn-xs">Profil</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-8 text-xs text-gray-400">Aucun lead dans cette campagne</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add Lead Modal --}}
    <div x-show="addLeadOpen" class="modal-backdrop" x-transition>
        <div class="modal-box max-w-md">
            <div class="modal-header">
                <h3 class="font-semibold">Ajouter un lead</h3>
                <button @click="addLeadOpen=false" class="btn-ghost btn-icon">✕</button>
            </div>
            <form method="POST" action="{{ route('campaigns.addLead', $campaign) }}">
                @csrf
                <div class="modal-body">
                    <div>
                        <label class="form-label">Chercher un lead</label>
                        <input type="text" name="lead_search" class="form-input" placeholder="Nom ou téléphone…"
                               list="leads-list">
                        <input type="hidden" name="lead_id" id="lead_id_hidden">
                        {{-- datalist populated via AJAX or static --}}
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Ou créer un nouveau</label>
                        <a href="{{ route('leads.create') }}" class="btn-secondary btn-sm">+ Nouveau lead</a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="addLeadOpen=false" class="btn-secondary">Annuler</button>
                    <button type="submit" class="btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
