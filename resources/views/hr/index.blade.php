<x-layouts.app title="RH">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Ressources Humaines</h1>
            <p class="page-subtitle">{{ $profiles->count() }} profil(s)</p>
        </div>
        <a href="{{ route('hr.create') }}" class="btn-primary btn-sm">+ Nouveau profil</a>
    </div>

    @if($expiringDocs->count() > 0)
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
        <p class="text-sm font-medium text-amber-800 mb-2">⚠ Documents expirant dans 30 jours ({{ $expiringDocs->count() }})</p>
        <div class="flex flex-wrap gap-2">
            @foreach($expiringDocs as $doc)
                <a href="{{ route('hr.show', $doc->profile) }}" class="badge-orange text-xs">
                    {{ $doc->profile->full_name }} — {{ $doc->title }} ({{ $doc->expires_at->format('d/m/Y') }})
                </a>
            @endforeach
        </div>
    </div>
    @endif

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Fonction</th>
                        <th>Contrat</th>
                        <th>Date embauche</th>
                        <th>Salaire base</th>
                        <th>Documents</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($profiles as $profile)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-700 text-xs font-semibold flex-shrink-0">
                                        {{ substr($profile->full_name, 0, 1) }}
                                    </div>
                                    <a href="{{ route('hr.show', $profile) }}" class="font-medium text-sm hover:text-blue-600">{{ $profile->full_name }}</a>
                                </div>
                            </td>
                            <td class="text-xs text-gray-500">{{ $profile->role_title ?? '—' }}</td>
                            <td class="text-xs text-gray-500">{{ $profile->contract_type ?? '—' }}</td>
                            <td class="text-xs text-gray-500">{{ $profile->hire_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-xs font-semibold">{{ $profile->base_salary ? number_format($profile->base_salary,0).' Dh' : '—' }}</td>
                            <td>
                                @php $hasExpiring = $profile->documents->filter(fn($d) => $d->expires_at && $d->expires_at->lte(now()->addDays(30)))->count(); @endphp
                                <span class="{{ $hasExpiring ? 'badge-orange' : 'badge-gray' }}">{{ $profile->documents->count() }} doc(s)</span>
                            </td>
                            <td>
                                <div class="flex gap-1">
                                    <a href="{{ route('hr.show', $profile) }}" class="btn-ghost btn-xs">Voir</a>
                                    <a href="{{ route('hr.edit', $profile) }}" class="btn-ghost btn-xs">Modifier</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-gray-400 text-sm">Aucun profil RH</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</x-layouts.app>
