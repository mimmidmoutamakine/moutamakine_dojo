<x-layouts.app title="Historique paiement">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Historique paiement</h1>
            <p class="page-subtitle">{{ $payment->student?->full_name }}</p>
        </div>
        <a href="{{ route('payments.show', $payment) }}" class="btn-secondary btn-sm">← Paiement</a>
    </div>

    @php
        $pc = \App\Models\Payment::statusColor($payment->status);
        $pctPaid = $payment->amount_due > 0 ? min(100, $payment->amount_paid / $payment->amount_due * 100) : 0;
    @endphp
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-sm">Détails du paiement</h3>
            <span class="badge badge-{{ $pc }}">{{ ['pending'=>'En attente','partial'=>'Partiel','paid'=>'Payé','overdue'=>'En retard','frozen'=>'Gelé','waived'=>'Annulé'][$payment->status] ?? ucfirst($payment->status) }}</span>
        </div>
        <div class="card-body space-y-4 text-sm">
            {{-- Progress --}}
            <div>
                <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                    <span>Payé : <strong class="text-emerald-600">{{ number_format($payment->amount_paid,0) }} Dh</strong></span>
                    <span>Dû : <strong class="text-gray-700">{{ number_format($payment->amount_due,0) }} Dh</strong></span>
                </div>
                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-2 rounded-full {{ $pctPaid >= 100 ? 'bg-emerald-400' : 'bg-blue-400' }}"
                         style="width: {{ $pctPaid }}%;"></div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-xs text-gray-400 mb-0.5">Échéance</p>
                    <p class="font-medium">{{ $payment->due_date->format('d/m/Y') }}</p>
                </div>
                @if($payment->paid_at)
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Payé le</p>
                        <p class="font-medium text-emerald-600">{{ $payment->paid_at->format('d/m/Y') }}</p>
                    </div>
                @endif
                @if($payment->coupon)
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Coupon</p>
                        <code class="text-xs bg-gray-100 px-2 py-0.5 rounded">{{ $payment->coupon->code }}</code>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($frozenEntries->count() > 0)
    <div class="card">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-indigo-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Solde figé</h3>
            </div>
        </div>
        <div class="divide-y divide-gray-50">
            @foreach($frozenEntries as $entry)
                @php $tc = ['freeze'=>'blue','use'=>'green','refund'=>'gray','expire'=>'red'][$entry->type] ?? 'gray'; @endphp
                <div class="px-5 py-3 flex items-center gap-4 hover:bg-gray-50/60 transition-colors">
                    <span class="text-xs text-gray-400 w-20 flex-shrink-0">{{ $entry->created_at->format('d/m/Y') }}</span>
                    <span class="badge badge-{{ $tc }} flex-shrink-0">{{ ucfirst($entry->type) }}</span>
                    <span class="text-sm font-bold text-gray-800 flex-1">{{ number_format($entry->amount_frozen,0) }} Dh</span>
                    @if($entry->reason)
                        <span class="text-xs text-gray-400 italic">{{ $entry->reason }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
</x-layouts.app>
