<x-layouts.app title="Modifier achat">
<div class="max-w-md mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier achat</h1></div>
        <a href="{{ route('purchases.show', $purchase) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <p class="text-sm text-gray-500 mb-4">{{ $purchase->student?->full_name }} · {{ $purchase->purchased_at->format('d/m/Y') }}</p>
            <form method="POST" action="{{ route('purchases.update', $purchase) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label">Méthode de paiement</label>
                    <select name="method" class="form-select">
                        @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile','cheque'=>'Chèque'] as $v=>$l)
                            <option value="{{ $v }}" @selected(old('method', $purchase->method)===$v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea" rows="2">{{ old('notes', $purchase->notes) }}</textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('purchases.show', $purchase) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
