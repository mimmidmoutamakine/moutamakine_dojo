<x-layouts.app title="Modifier {{ $stock->name }}">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier {{ $stock->name }}</h1></div>
        <a href="{{ route('stock.show', $stock) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('stock.update', $stock) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="name" value="{{ old('name', $stock->name) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Prix unitaire (Dh) *</label>
                        <input type="number" name="unit_price" value="{{ old('unit_price', $stock->unit_price) }}" class="form-input" step="0.01" required>
                    </div>
                    <div>
                        <label class="form-label">Quantité</label>
                        <input type="number" name="quantity" value="{{ old('quantity', $stock->quantity) }}" class="form-input" min="0">
                    </div>
                    <div>
                        <label class="form-label">Seuil alerte bas</label>
                        <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $stock->low_stock_threshold) }}" class="form-input" min="0">
                    </div>
                    <div>
                        <label class="form-label">Formation associée</label>
                        <select name="formation_id" class="form-select">
                            <option value="">—</option>
                            @foreach($formations as $f)
                                <option value="{{ $f->id }}" @selected(old('formation_id', $stock->formation_id)==$f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Fournisseur</label>
                        <input type="text" name="supplier" value="{{ old('supplier', $stock->supplier) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Actif</label>
                        <select name="is_active" class="form-select">
                            <option value="1" @selected($stock->is_active)>Oui</option>
                            <option value="0" @selected(!$stock->is_active)>Non</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2">{{ old('notes', $stock->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('stock.show', $stock) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
