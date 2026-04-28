<x-layouts.app title="Modifier paiement">
<div class="max-w-md mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier paiement</h1></div>
        <a href="{{ route('payments.show', $payment) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <p class="text-sm text-gray-500 mb-4">{{ $payment->student?->full_name }} · {{ $payment->due_date->format('d/m/Y') }}</p>
            <form method="POST" action="{{ route('payments.update', $payment) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="form-label">Montant dû (Dh)</label>
                        <input type="number" name="amount_due" value="{{ old('amount_due', $payment->amount_due) }}" class="form-input" step="0.01" min="0">
                        <p class="text-xs text-gray-400 mt-1">Corrige un montant mal généré</p>
                    </div>
                    <div>
                        <label class="form-label">Montant payé (Dh)</label>
                        <input type="number" name="amount_paid" value="{{ old('amount_paid', $payment->amount_paid) }}" class="form-input" step="0.01" min="0">
                    </div>
                </div>
                <div>
                    <label class="form-label">Méthode</label>
                    <select name="method" class="form-select">
                        @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile','cheque'=>'Chèque'] as $v=>$l)
                            <option value="{{ $v }}" @selected(old('method', $payment->method)===$v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Date d'échéance</label>
                    <input type="date" name="due_date" value="{{ old('due_date', $payment->due_date->format('Y-m-d')) }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea" rows="2">{{ old('notes', $payment->notes) }}</textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('payments.show', $payment) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
