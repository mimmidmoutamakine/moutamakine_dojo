<x-layouts.app title="Achat">
<div class="max-w-2xl mx-auto space-y-5">

    <div class="page-header">
        <div>
            <h1 class="page-title">Achat #{{ $purchase->id }}</h1>
            <p class="page-subtitle">{{ $purchase->student?->full_name }} · {{ $purchase->purchased_at->format('d/m/Y') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('students.show', $purchase->student) }}" class="btn-secondary btn-sm">Étudiant</a>
            <a href="{{ route('purchases.index') }}" class="btn-secondary btn-sm">← Retour</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            @php $pc = ['paid'=>'green','partial'=>'yellow','unpaid'=>'red'][$purchase->status] ?? 'gray'; @endphp
            <span class="badge badge-{{ $pc }}">{{ ucfirst($purchase->status) }}</span>
            <span class="text-xl font-bold">{{ number_format($purchase->total_amount, 0) }} Dh</span>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->items as $item)
                        <tr>
                            <td class="text-sm">{{ $item->item_name }}</td>
                            <td class="text-sm">{{ $item->quantity }}</td>
                            <td class="text-sm">{{ number_format($item->unit_price, 0) }} Dh</td>
                            <td class="text-sm font-semibold">{{ number_format($item->quantity * $item->unit_price, 0) }} Dh</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50">
                        <td colspan="3" class="text-right text-sm font-semibold px-4 py-3">Total</td>
                        <td class="text-sm font-bold px-4 py-3">{{ number_format($purchase->total_amount, 0) }} Dh</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td colspan="3" class="text-right text-sm text-emerald-600 px-4 py-2">Payé</td>
                        <td class="text-sm text-emerald-600 font-semibold px-4 py-2">{{ number_format($purchase->amount_paid, 0) }} Dh</td>
                    </tr>
                    @if($purchase->amount_paid < $purchase->total_amount)
                        <tr class="bg-red-50">
                            <td colspan="3" class="text-right text-sm text-red-600 px-4 py-2">Reste</td>
                            <td class="text-sm text-red-600 font-bold px-4 py-2">{{ number_format($purchase->total_amount - $purchase->amount_paid, 0) }} Dh</td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>
        <div class="card-body border-t text-sm space-y-2">
            @if($purchase->method)
                <div class="flex justify-between"><span class="text-gray-500">Méthode</span><span>{{ ucfirst($purchase->method) }}</span></div>
            @endif
            @if($purchase->recordedBy)
                <div class="flex justify-between"><span class="text-gray-500">Enregistré par</span><span>{{ $purchase->recordedBy->name }}</span></div>
            @endif
            @if($purchase->notes)
                <div><span class="text-gray-500">Notes</span><p class="text-gray-700 mt-1">{{ $purchase->notes }}</p></div>
            @endif
        </div>
    </div>

    @if(in_array($purchase->status, ['unpaid','partial']))
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-sm">Enregistrer paiement</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('purchases.pay', $purchase) }}" class="flex gap-3 items-end">
                @csrf
                <div>
                    <label class="form-label text-xs">Montant (Dh)</label>
                    <input type="number" name="amount_paid" value="{{ $purchase->total_amount - $purchase->amount_paid }}" class="form-input w-32" step="0.01">
                </div>
                <div>
                    <label class="form-label text-xs">Méthode</label>
                    <select name="method" class="form-select w-32">
                        @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile'] as $v=>$l)
                            <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-success">Payer</button>
            </form>
        </div>
    </div>
    @endif
</div>
</x-layouts.app>
