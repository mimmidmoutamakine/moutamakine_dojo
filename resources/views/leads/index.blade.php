<x-layouts.app title="Leads">

@php
    $statuses = \App\Models\Lead::leadStatuses();
@endphp

<div class="space-y-5" x-data="{
    addDialog: false,
    addForm: { full_name:'', phone:'', whatsapp:'', language_interest:'', source:'', group_interest_id:'', notes:'' },

    convertDialog: false,
    convertLead: {},
    convertForm: { group_id:'', enrolled_at:'' },
    openConvert(lead) { this.convertLead = lead; this.convertForm = { group_id: lead.group_interest_id ?? '', enrolled_at: '' }; this.convertDialog = true; },
}">

    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Leads</h1>
            <p class="page-subtitle">Prospects et suivi</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('campaigns.index') }}" class="btn-secondary btn-sm">Campagnes</a>
            <button @click="addDialog=true" class="btn-primary btn-sm">+ Nouveau lead</button>
        </div>
    </div>

    {{-- Stats strip --}}
    <div class="grid grid-cols-3 sm:grid-cols-5 gap-3">
        @foreach([
            ['l'=>'Nouveaux',   'v'=>$stats['new'],       's'=>'new',       'c'=>'gray',   'bg'=>'bg-gray-50'],
            ['l'=>'Contactés',  'v'=>$stats['contacted'], 's'=>'contacted', 'c'=>'blue',   'bg'=>'bg-blue-50'],
            ['l'=>'Intro',      'v'=>$stats['intro'],     's'=>'intro',     'c'=>'indigo', 'bg'=>'bg-indigo-50'],
            ['l'=>'Confirmés',  'v'=>$stats['confirmed'], 's'=>'confirmed', 'c'=>'amber',  'bg'=>'bg-amber-50'],
            ['l'=>'Inscrits',   'v'=>$stats['enrolled'],  's'=>'enrolled',  'c'=>'green',  'bg'=>'bg-emerald-50'],
        ] as $s)
        <a href="{{ route('leads.index', ['status'=>$s['s']]) }}"
           class="stats-strip-item {{ $s['bg'] }} border border-gray-100/50 hover:shadow-md transition-all hover:-translate-y-0.5 {{ request('status')===$s['s'] ? 'ring-2 ring-'.$s['c'].'-400' : '' }}">
            <div class="stats-strip-value text-{{ $s['c'] }}-600">{{ $s['v'] }}</div>
            <div class="stats-strip-label">{{ $s['l'] }}</div>
        </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <div class="flex-1 min-w-44">
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-input" placeholder="Nom ou téléphone…">
        </div>
        <select name="status" class="form-select w-40">
            <option value="">Tous statuts</option>
            @foreach($statuses as $v => $l)
                <option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>
            @endforeach
        </select>
        <select name="language" class="form-select w-28">
            <option value="">Langue</option>
            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                <option value="{{ $l }}" @selected(request('language')===$l)>{{ $l }}</option>
            @endforeach
        </select>
        <select name="source" class="form-select w-36">
            <option value="">Source</option>
            @foreach(['facebook'=>'Facebook','instagram'=>'Instagram','referral'=>'Référence','website'=>'Site web','walk_in'=>'Passage','other'=>'Autre'] as $v=>$l)
                <option value="{{ $v }}" @selected(request('source')===$v)>{{ $l }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm">Reset</a>
        <a href="{{ route('leads.index', ['show_all'=>1]) }}" class="btn-ghost btn-sm text-xs">Voir tous</a>
    </form>

    {{-- Table --}}
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>Langue / Niveau</th>
                        <th>Groupe visé</th>
                        <th>Source</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads as $lead)
                        @php
                            $avatarGrads = ['linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#ec4899,#db2777)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#10b981,#059669)'];
                            $leadAvatarGrad = $avatarGrads[ord($lead->full_name[0] ?? 'A') % count($avatarGrads)];
                        @endphp
                        <tr class="group/row">
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm"
                                         style="background: {{ $leadAvatarGrad }};">
                                        {{ substr($lead->full_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('leads.show', $lead) }}"
                                           class="font-medium text-gray-900 hover:text-blue-600 text-sm">
                                            {{ $lead->full_name }}
                                        </a>
                                        @if($lead->is_converted)
                                            <span class="badge-green ml-1 text-xs">Inscrit</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs text-gray-600 whitespace-nowrap">{{ $lead->phone }}</td>
                            <td>
                                @if($lead->language_interest)
                                    <span class="badge-indigo">{{ $lead->language_interest }}</span>
                                @endif
                                @if($lead->desired_level)
                                    <span class="badge-gray ml-1">{{ $lead->desired_level }}</span>
                                @endif
                            </td>
                            <td>
                                @if($lead->groupInterest)
                                    <span class="badge-gray">{{ $lead->groupInterest->code }}</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="text-xs text-gray-500">{{ ucfirst($lead->source ?? '—') }}</td>

                            {{-- Inline status dropdown --}}
                            <td x-data="{ open: false }">
                                @php $sc = \App\Models\Lead::leadStatusColor($lead->status); @endphp
                                <div class="relative">
                                    <button @click="open=!open"
                                            class="badge badge-{{ $sc }} cursor-pointer hover:opacity-80 select-none">
                                        {{ $statuses[$lead->status] ?? $lead->status }}
                                        <svg class="w-2.5 h-2.5 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="open" @click.outside="open=false"
                                         class="absolute top-full mt-1 left-0 bg-white border border-gray-200 rounded-xl shadow-xl z-20 py-1 w-40">
                                        @foreach($statuses as $sv => $sl)
                                            <form method="POST" action="{{ route('leads.status', $lead) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $sv }}">
                                                <button type="submit"
                                                        class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50
                                                               {{ $lead->status === $sv ? 'font-semibold text-blue-600' : 'text-gray-700' }}">
                                                    {{ $sl }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('leads.show', $lead) }}" class="btn-ghost btn-xs" title="Profil">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    @if($lead->whatsapp_number)
                                        <a href="{{ \App\Helpers\WhatsApp::leadFollowupUrl($lead) }}" target="_blank"
                                           class="btn-whatsapp btn-xs" title="WhatsApp">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        </a>
                                    @endif
                                    @if(!$lead->is_converted)
                                        <button @click="openConvert({
                                                    id: '{{ $lead->id }}',
                                                    name: '{{ addslashes($lead->full_name) }}',
                                                    group_interest_id: '{{ $lead->group_interest_id ?? '' }}'
                                                })"
                                                class="btn-success btn-xs" title="Convertir en étudiant">
                                            Inscrire
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                                    </div>
                                    <p class="text-sm font-medium text-gray-500">Aucun lead trouvé</p>
                                    <button @click="addDialog=true" class="btn-primary btn-sm mt-4">+ Ajouter un lead</button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($leads->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $leads->links() }}</div>
        @endif
    </div>

    {{-- ═══ ADD LEAD DIALOG ═══ --}}
    <div x-show="addDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="addDialog=false">
        <div class="modal-box max-w-lg" @click.stop>
            <div class="modal-header">
                <h3 class="font-semibold text-gray-900">Nouveau lead</h3>
                <button @click="addDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <form method="POST" action="{{ route('leads.store') }}">
                @csrf
                <div class="modal-body grid grid-cols-2 gap-3">
                    <div class="col-span-2 form-group mb-0">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" class="form-input" required autofocus>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Téléphone *</label>
                        <input type="text" name="phone" class="form-input" required placeholder="0600000000">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" class="form-input" placeholder="si différent">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Langue souhaitée</label>
                        <select name="language_interest" class="form-select">
                            <option value="">—</option>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Niveau</label>
                        <input type="text" name="desired_level" class="form-input" placeholder="Débutant, A1, B2…">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Groupe visé</label>
                        <select name="group_interest_id" class="form-select">
                            <option value="">—</option>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->code }} — {{ $g->language }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Source</label>
                        <select name="source" class="form-select">
                            <option value="">—</option>
                            @foreach(['facebook'=>'Facebook','instagram'=>'Instagram','referral'=>'Référence','website'=>'Site web','walk_in'=>'Passage','other'=>'Autre'] as $v=>$l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2 form-group mb-0">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2" placeholder="Remarques optionnelles…"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="addDialog=false" class="btn-secondary btn-sm">Annuler</button>
                    <button type="submit" class="btn-primary btn-sm">Créer le lead</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ CONVERT DIALOG ═══ --}}
    <div x-show="convertDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="convertDialog=false">
        <div class="modal-box max-w-sm" @click.stop>
            <div class="modal-header">
                <div>
                    <h3 class="font-semibold text-gray-900">Inscrire comme étudiant</h3>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="convertLead.name"></p>
                </div>
                <button @click="convertDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <template x-if="convertDialog">
                <form method="POST" :action="'/leads/'+convertLead.id+'/convert'">
                    @csrf
                    <div class="modal-body space-y-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Groupe *</label>
                            <select name="group_id" class="form-select" x-model="convertForm.group_id" required>
                                <option value="">Sélectionner un groupe…</option>
                                @foreach($groups as $g)
                                    <option value="{{ $g->id }}">{{ $g->code }} — {{ $g->language }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Date d'inscription</label>
                            <input type="date" name="enrolled_at" class="form-input" x-model="convertForm.enrolled_at">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" @click="convertDialog=false" class="btn-secondary btn-sm">Annuler</button>
                        <button type="submit" class="btn-success btn-sm">Inscrire</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
</x-layouts.app>
