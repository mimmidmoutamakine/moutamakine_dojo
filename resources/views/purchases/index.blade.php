<x-layouts.app title="Achats">
<div class="space-y-5">

    <div class="page-header">
        <div>
            <h1 class="page-title">Achats</h1>
            <p class="page-subtitle">Articles vendus aux étudiants</p>
        </div>
        <a href="{{ route('purchases.create') }}" class="btn-primary btn-sm">+ Nouvel achat</a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="stats-strip-item">
            <div class="stats-strip-value text-red-600">{{ number_format($stats['total_unpaid'],0) }} Dh</div>
            <div class="stats-strip-label">Impayé total</div>
        </div>
        <div class="stats-strip-item">
            <div class="stats-strip-value text-emerald-600">{{ number_format($stats['purchases_today'],0) }} Dh</div>
            <div class="stats-strip-label">Ventes aujourd'hui</div>
        </div>
        <div class="stats-strip-item">
            <div class="stats-strip-value text-amber-500">{{ $stats['pending_requests'] }}</div>
            <div class="stats-strip-label">Demandes en attente</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="text" name="search" value="{{ request('search') }}" class="form-input w-48" placeholder="Nom étudiant…">
        <select name="group_id" class="form-select w-44">
            <option value="">Tous les groupes</option>
            {{-- Groups would need to be passed from controller --}}
        </select>
        <button type="submit" class="btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('purchases.index') }}" class="btn-secondary btn-sm">Reset</a>
    </form>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Groupe</th>
                        <th>Achats impayés</th>
                        <th>Montant dû</th>
                        <th>Demandes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        @php $hasUnpaid = $student->unpaid_purchases_count > 0; @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-700 text-xs font-semibold flex-shrink-0">
                                        {{ substr($student->full_name, 0, 1) }}
                                    </div>
                                    <a href="{{ route('students.show', $student) }}" class="font-medium text-sm hover:text-blue-600">{{ $student->full_name }}</a>
                                </div>
                            </td>
                            <td class="text-xs text-gray-500">{{ $student->group?->code ?? '—' }}</td>
                            <td>
                                @if($hasUnpaid)
                                    <span class="badge-red">{{ $student->unpaid_purchases_count }}</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="{{ $hasUnpaid ? 'text-red-600 font-semibold' : 'text-gray-400' }} text-sm">
                                {{ $hasUnpaid ? number_format($student->unpaid_amount ?? 0,0).' Dh' : '—' }}
                            </td>
                            <td>
                                @if($student->pending_requests > 0)
                                    <span class="badge-orange">{{ $student->pending_requests }} demande(s)</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('purchases.create', ['student_id' => $student->id]) }}" class="btn-primary btn-xs">+ Achat</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-gray-400 text-sm">Aucun étudiant</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students->hasPages())
            <div class="px-5 py-3 border-t">{{ $students->links() }}</div>
        @endif
    </div>
</div>
</x-layouts.app>
