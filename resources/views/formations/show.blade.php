<x-layouts.app title="{{ $formation->name }}">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $formation->name }}</h1>
            <p class="page-subtitle">{{ $formation->language }} {{ $formation->level }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('formations.edit', $formation) }}" class="btn-secondary btn-sm">Modifier</a>
            <a href="{{ route('formations.index') }}" class="btn-secondary btn-sm">← Retour</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Informations</h3></div>
            <div class="card-body space-y-2 text-sm">
                @if($formation->code)
                    <div class="flex justify-between"><span class="text-gray-500">Code</span><span>{{ $formation->code }}</span></div>
                @endif
                @if($formation->duration_weeks)
                    <div class="flex justify-between"><span class="text-gray-500">Durée</span><span>{{ $formation->duration_weeks }} semaines</span></div>
                @endif
                @if($formation->reference_price)
                    <div class="flex justify-between"><span class="text-gray-500">Prix référence</span><span class="font-semibold">{{ number_format($formation->reference_price,0) }} Dh</span></div>
                @endif
                <div class="flex justify-between">
                    <span class="text-gray-500">Statut</span>
                    @if($formation->is_active) <span class="badge-green">Actif</span> @else <span class="badge-gray">Inactif</span> @endif
                </div>
                @if($formation->description)
                    <div class="pt-2 border-t"><p class="text-xs text-gray-500">{{ $formation->description }}</p></div>
                @endif
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <h3 class="font-semibold text-sm">Groupes ({{ $formation->groups->count() }})</h3>
                <a href="{{ route('groups.create') }}" class="btn-secondary btn-xs">+ Groupe</a>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Code</th><th>Prof</th><th>Statut</th><th>Étudiants</th></tr>
                    </thead>
                    <tbody>
                        @forelse($formation->groups as $group)
                            <tr>
                                <td><a href="{{ route('groups.show', $group) }}" class="text-blue-600 hover:underline font-semibold text-xs">{{ $group->code }}</a></td>
                                <td class="text-xs text-gray-500">{{ $group->teacher?->full_name ?? '—' }}</td>
                                <td>
                                    @php $sc = ['future'=>'gray','intro'=>'indigo','active'=>'green','paused'=>'yellow','completed'=>'blue'][$group->status] ?? 'gray'; @endphp
                                    <span class="badge badge-{{ $sc }}">{{ ucfirst($group->status) }}</span>
                                </td>
                                <td class="text-xs font-semibold">{{ $group->active_students_count ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-6 text-xs text-gray-400">Aucun groupe</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</x-layouts.app>
