<x-layouts.app title="Ajouter article">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Ajouter un article</h1></div>
        <a href="{{ route('stock.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('stock.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Catégorie *</label>
                        <select name="category" class="form-select" required>
                            @foreach(['book'=>'Livre','supplies'=>'Fournitures','printed'=>'Imprimé','service'=>'Service','misc'=>'Divers'] as $v=>$l)
                                <option value="{{ $v }}" @selected(old('category')===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Code / Référence</label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Prix unitaire (Dh) *</label>
                        <input type="number" name="unit_price" value="{{ old('unit_price') }}" class="form-input" step="0.01" required>
                    </div>
                    <div>
                        <label class="form-label">Quantité *</label>
                        <input type="number" name="quantity" value="{{ old('quantity', 0) }}" class="form-input" min="0" required>
                    </div>
                    <div>
                        <label class="form-label">Seuil alerte bas</label>
                        <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', 3) }}" class="form-input" min="0">
                    </div>
                    <div>
                        <label class="form-label">Formation associée</label>
                        <select name="formation_id" class="form-select">
                            <option value="">—</option>
                            @foreach($formations as $f)
                                <option value="{{ $f->id }}" @selected(old('formation_id')==$f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Fournisseur</label>
                        <input type="text" name="supplier" value="{{ old('supplier') }}" class="form-input">
                    </div>
                    {{-- Book-specific --}}
                    <div>
                        <label class="form-label">Langue (livre)</label>
                        <select name="book_language" class="form-select">
                            <option value="">—</option>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}" @selected(old('book_language')===$l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Niveau (livre)</label>
                        <input type="text" name="book_level" value="{{ old('book_level') }}" class="form-input" placeholder="A1, B2…">
                    </div>
                    <div>
                        <label class="form-label">Auteur</label>
                        <input type="text" name="book_author" value="{{ old('book_author') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Éditeur</label>
                        <input type="text" name="book_publisher" value="{{ old('book_publisher') }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Ajouter au stock</button>
                    <a href="{{ route('stock.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
