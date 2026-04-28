<x-layouts.app title="Stock">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Stock</h1>
            <p class="page-subtitle">{{ $stats['total'] }} articles · {{ $stats['low_stock'] }} en stock bas · {{ $stats['out_stock'] }} épuisés</p>
        </div>
        <a href="{{ route('stock.create') }}" class="btn-primary btn-sm">+ Ajouter article</a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-4 gap-3">
        @foreach([['Total actifs',$stats['total'],''],['Stock bas',$stats['low_stock'],'text-amber-500'],['Épuisés',$stats['out_stock'],'text-red-600'],['Livres',$stats['books'],'text-blue-600']] as [$l,$v,$c])
            <div class="stats-strip-item">
                <div class="stats-strip-value {{ $c }}">{{ $v }}</div>
                <div class="stats-strip-label">{{ $l }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="text" name="search" value="{{ request('search') }}" class="form-input w-48" placeholder="Nom article…">
        <select name="category" class="form-select w-36">
            <option value="">Toutes catégories</option>
            @foreach(['book'=>'Livre','supplies'=>'Fournitures','printed'=>'Imprimé','service'=>'Service','misc'=>'Divers'] as $v=>$l)
                <option value="{{ $v }}" @selected(request('category')===$v)>{{ $l }}</option>
            @endforeach
        </select>
        <select name="language" class="form-select w-28">
            <option value="">Toutes langues</option>
            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                <option value="{{ $l }}" @selected(request('language')===$l)>{{ $l }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="low_stock" value="1" @checked(request('low_stock')) class="rounded border-gray-300">
            Stock bas
        </label>
        <button type="submit" class="btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('stock.index') }}" class="btn-secondary btn-sm">Reset</a>
    </form>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Prix unit.</th>
                        <th>Quantité</th>
                        <th>Seuil bas</th>
                        <th>Formation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        @php $isLow = $item->quantity <= $item->low_stock_threshold && $item->quantity > 0; $isOut = $item->quantity === 0; @endphp
                        <tr class="{{ $isOut ? 'bg-red-50' : ($isLow ? 'bg-amber-50' : '') }}">
                            <td>
                                <div>
                                    <a href="{{ route('stock.show', $item) }}" class="font-medium text-sm hover:text-blue-600">{{ $item->name }}</a>
                                    @if($item->code) <span class="text-xs text-gray-400 ml-1">({{ $item->code }})</span> @endif
                                    @if($item->book_language) <span class="badge-indigo ml-1">{{ $item->book_language }}</span> @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge-gray text-xs">{{ ucfirst($item->category) }}</span>
                            </td>
                            <td class="text-sm font-semibold">{{ number_format($item->unit_price,0) }} Dh</td>
                            <td>
                                @if($isOut)
                                    <span class="badge-red font-semibold">0</span>
                                @elseif($isLow)
                                    <span class="badge-yellow font-semibold">{{ $item->quantity }}</span>
                                @else
                                    <span class="text-sm font-semibold text-emerald-600">{{ $item->quantity }}</span>
                                @endif
                            </td>
                            <td class="text-xs text-gray-500">{{ $item->low_stock_threshold }}</td>
                            <td class="text-xs text-gray-500">{{ $item->formation?->name ?? '—' }}</td>
                            <td>
                                <div class="flex gap-1">
                                    <a href="{{ route('stock.show', $item) }}" class="btn-ghost btn-xs">Voir</a>
                                    <a href="{{ route('stock.edit', $item) }}" class="btn-ghost btn-xs">Modifier</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-10 text-gray-400 text-sm">Aucun article</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="px-5 py-3 border-t">{{ $items->links() }}</div>
        @endif
    </div>
</div>
</x-layouts.app>
