<x-layouts.app title="{{ $lead->full_name }}">

@php
    $statuses = \App\Models\Lead::leadStatuses();
    $sc = \App\Models\Lead::leadStatusColor($lead->status);
    $groups = \App\Models\Group::orderBy('code')->get();
@endphp

<div class="space-y-5" x-data="{
    convertDialog: false,
    convertForm: { group_id: '{{ $lead->group_interest_id ?? '' }}', enrolled_at: '' },
}">

    @php
        $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
        $heroGrad = $avatarGrads[ord($lead->full_name[0] ?? 'A') % count($avatarGrads)];
    @endphp

    {{-- Hero card --}}
    <div class="card overflow-hidden">
        <div class="h-1.5 w-full" style="background: {{ $heroGrad }};"></div>
        <div class="p-5 flex items-center gap-4 flex-wrap">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white text-xl font-bold shadow-md flex-shrink-0"
                 style="background: {{ $heroGrad }};">
                {{ substr($lead->full_name, 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl font-bold text-gray-900">{{ $lead->full_name }}</h1>
                    @php $sc2 = \App\Models\Lead::leadStatusColor($lead->status); $sl = $statuses[$lead->status] ?? $lead->status; @endphp
                    <span class="badge badge-{{ $sc2 }}">{{ $sl }}</span>
                    @if($lead->is_converted)
                        <span class="inline-flex items-center gap-1 text-xs text-emerald-600 font-semibold bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Converti
                        </span>
                    @endif
                </div>
                <div class="flex items-center gap-4 mt-1.5 text-xs text-gray-500 flex-wrap">
                    @if($lead->phone)
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            {{ $lead->phone }}
                        </span>
                    @endif
                    @if($lead->language_interest)
                        <span class="font-medium text-gray-700">{{ $lead->language_interest }}</span>
                    @endif
                    @if($lead->desired_level)
                        <span>{{ $lead->desired_level }}</span>
                    @endif
                    @if($lead->source)
                        <span class="text-gray-400">via {{ ucfirst($lead->source) }}</span>
                    @endif
                </div>
            </div>
            <div class="flex gap-2 flex-shrink-0 flex-wrap">
                @if($lead->whatsapp_number)
                    <a href="{{ \App\Helpers\WhatsApp::leadFollowupUrl($lead) }}" target="_blank" class="btn-whatsapp btn-sm">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        WhatsApp
                    </a>
                @endif
                @if(!$lead->is_converted)
                    <a href="{{ route('leads.edit', $lead) }}" class="btn-secondary btn-sm">Modifier</a>
                    <button @click="convertDialog=true" class="btn-success btn-sm">Inscrire →</button>
                @else
                    <a href="{{ route('students.show', $lead->student) }}" class="btn-primary btn-sm">Voir étudiant →</a>
                @endif
                <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm">← Retour</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Info + Status --}}
        <div class="space-y-4">

            {{-- Status pipeline --}}
            @if(!$lead->is_converted)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-sm">Statut</h3></div>
                <div class="card-body">
                    <div class="flex flex-wrap gap-1.5 mb-3">
                        @foreach($statuses as $sv => $sl)
                            @php $active = $lead->status === $sv; $color = \App\Models\Lead::leadStatusColor($sv); @endphp
                            <form method="POST" action="{{ route('leads.status', $lead) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $sv }}">
                                <button type="submit"
                                        class="badge badge-{{ $color }} {{ $active ? 'ring-2 ring-offset-1 ring-'.$color.'-400' : 'opacity-50 hover:opacity-100' }} cursor-pointer transition-opacity">
                                    {{ $sl }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('leads.status', $lead) }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="status" value="{{ $lead->status }}">
                        <input type="text" name="note" class="form-input text-xs flex-1" placeholder="Note (optionnelle)…">
                        <button type="submit" class="btn-secondary btn-sm text-xs">+ Note</button>
                    </form>
                </div>
            </div>
            @endif

            {{-- Info card --}}
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-sm">Informations</h3></div>
                <div class="card-body space-y-2 text-sm">
                    @if($lead->email)
                        <div class="flex justify-between"><span class="text-gray-500">Email</span><span>{{ $lead->email }}</span></div>
                    @endif
                    @if($lead->source)
                        <div class="flex justify-between"><span class="text-gray-500">Source</span><span>{{ ucfirst($lead->source) }}</span></div>
                    @endif
                    @if($lead->age_range)
                        <div class="flex justify-between"><span class="text-gray-500">Âge</span><span>{{ $lead->age_range }}</span></div>
                    @endif
                    @if($lead->groupInterest)
                        <div class="flex justify-between"><span class="text-gray-500">Groupe visé</span>
                            <a href="{{ route('groups.show', $lead->groupInterest) }}" class="text-blue-600 hover:underline">{{ $lead->groupInterest->code }}</a>
                        </div>
                    @endif
                    @if($lead->is_converted && $lead->student)
                        <div class="flex justify-between pt-2 border-t">
                            <span class="text-gray-500">Étudiant</span>
                            <a href="{{ route('students.show', $lead->student) }}" class="text-blue-600 hover:underline">{{ $lead->student->full_name }}</a>
                        </div>
                    @endif
                    @if($lead->notes)
                        <div class="pt-2 border-t"><p class="text-xs text-gray-500">{{ $lead->notes }}</p></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- History --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Status history --}}
            @if($lead->statusHistories->count() > 0)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-sm">Historique des statuts</h3></div>
                <div class="card-body divide-y divide-gray-50">
                    @foreach($lead->statusHistories as $history)
                        <div class="flex items-start gap-3 py-2 text-sm first:pt-0 last:pb-0">
                            <span class="text-xs text-gray-400 whitespace-nowrap mt-0.5 w-20 flex-shrink-0">
                                {{ $history->created_at->format('d/m/Y') }}
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if($history->from_status)
                                        @php $fc = \App\Models\Lead::leadStatusColor($history->from_status); @endphp
                                        <span class="badge badge-{{ $fc }} opacity-60">{{ $statuses[$history->from_status] ?? $history->from_status }}</span>
                                        <span class="text-gray-400 text-xs">→</span>
                                    @endif
                                    @php $tc = \App\Models\Lead::leadStatusColor($history->to_status); @endphp
                                    <span class="badge badge-{{ $tc }}">{{ $statuses[$history->to_status] ?? $history->to_status }}</span>
                                    @if($history->changed_by_name)
                                        <span class="text-xs text-gray-400">par {{ $history->changed_by_name }}</span>
                                    @endif
                                </div>
                                @if($history->note)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $history->note }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Campaign entries --}}
            @if($lead->campaignEntries->count() > 0)
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-sm">Campagnes</h3></div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Campagne</th>
                                <th>Groupe</th>
                                <th>Statut campagne</th>
                                <th>Mis à jour</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lead->campaignEntries as $entry)
                                <tr>
                                    <td class="text-xs">
                                        <a href="{{ route('campaigns.show', $entry->campaign) }}" class="text-blue-600 hover:underline">{{ $entry->campaign->name }}</a>
                                    </td>
                                    <td class="text-xs">{{ $entry->campaign->group?->code ?? '—' }}</td>
                                    <td>
                                        @php $color = \App\Models\Lead::statusColor($entry->status); @endphp
                                        <span class="badge badge-{{ $color }}">{{ $entry->status }}</span>
                                    </td>
                                    <td class="text-xs text-gray-400">{{ $entry->updated_at->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

        </div>
    </div>

    {{-- ═══ CONVERT DIALOG ═══ --}}
    <div x-show="convertDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="convertDialog=false">
        <div class="modal-box max-w-sm" @click.stop>
            <div class="modal-header">
                <h3 class="font-semibold text-gray-900">Inscrire {{ $lead->full_name }}</h3>
                <button @click="convertDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <form method="POST" action="{{ route('leads.convert', $lead) }}">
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
        </div>
    </div>

</div>
</x-layouts.app>
