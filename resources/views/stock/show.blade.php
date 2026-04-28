<x-layouts.app title="{{ $stock->name }}">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $stock->name }}</h1>
            <p class="page-subtitle">{{ ucfirst($stock->category) }} @if($stock->book_language) · {{ $stock->book_language }} @if($stock->book_level) {{ $stock->book_level }} @endif @endif</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('stock.edit', $stock) }}" class="btn-secondary btn-sm">Modifier</a>
            <a href="{{ route('stock.index') }}" class="btn-secondary btn-sm">← Retour</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Informations</h3></div>
            <div class="card-body space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">Prix unitaire</span>
                    <span class="font-semibold">{{ number_format($stock->unit_price,0) }} Dh</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Quantité</span>
                    @php $isLow = $stock->quantity <= $stock->low_stock_threshold && $stock->quantity > 0; $isOut = $stock->quantity === 0; @endphp
                    <span class="font-semibold {{ $isOut ? 'text-red-600' : ($isLow ? 'text-amber-500' : 'text-emerald-600') }}">
                        {{ $stock->quantity }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Seuil alerte</span>
                    <span>{{ $stock->low_stock_threshold }}</span>
                </div>
                @if($stock->code)
                    <div class="flex justify-between"><span class="text-gray-500">Référence</span><code class="text-xs">{{ $stock->code }}</code></div>
                @endif
                @if($stock->supplier)
                    <div class="flex justify-between"><span class="text-gray-500">Fournisseur</span><span>{{ $stock->supplier }}</span></div>
                @endif
                @if($stock->formation)
                    <div class="flex justify-between">
                        <span class="text-gray-500">Formation</span>
                        <a href="{{ route('formations.show', $stock->formation) }}" class="text-blue-600 hover:underline">{{ $stock->formation->name }}</a>
                    </div>
                @endif
                @if($stock->book_author)
                    <div class="flex justify-between"><span class="text-gray-500">Auteur</span><span>{{ $stock->book_author }}</span></div>
                @endif
                @if($stock->book_publisher)
                    <div class="flex justify-between"><span class="text-gray-500">Éditeur</span><span>{{ $stock->book_publisher }}</span></div>
                @endif
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header"><h3 class="font-semibold text-sm">Mouvements de stock</h3></div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Quantité</th>
                            <th>Référence</th>
                            <th>Par</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stock->movements as $movement)
                            <tr>
                                <td class="text-xs">{{ $movement->created_at->format('d/m/Y') }}</td>
                                <td>
                                    @php $mc = ['in'=>'green','out'=>'red','adjustment'=>'blue'][$movement->type] ?? 'gray'; @endphp
                                    <span class="badge badge-{{ $mc }}">{{ ucfirst($movement->type) }}</span>
                                </td>
                                <td class="text-sm font-semibold {{ $movement->type === 'in' ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $movement->type === 'in' ? '+' : '-' }}{{ abs($movement->quantity) }}
                                </td>
                                <td class="text-xs text-gray-500">{{ $movement->reference ?? '—' }}</td>
                                <td class="text-xs text-gray-500">{{ $movement->recordedBy?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-6 text-xs text-gray-400">Aucun mouvement</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</x-layouts.app>
