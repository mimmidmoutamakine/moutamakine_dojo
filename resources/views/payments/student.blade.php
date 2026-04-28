<x-layouts.app title="Paiements — {{ $student->full_name }}">
<div class="space-y-5" x-data="{
    collectDialog: false,
    collectPayment: {},
    collectForm: { amount_paid: '', method: 'cash', notes: '' },
    openCollect(p) {
        this.collectPayment = p;
        this.collectForm = { amount_paid: p.remaining, method: 'cash', notes: '' };
        this.collectDialog = true;
    },
}">

    <div class="page-header">
        <div>
            <h1 class="page-title">Paiements — {{ $student->full_name }}</h1>
            @if($frozenBalance > 0)
                <p class="page-subtitle">Solde figé : <span class="font-semibold text-amber-600">{{ number_format($frozenBalance, 0) }} Dh</span></p>
            @endif
        </div>
        <a href="{{ route('students.show', $student) }}" class="btn-secondary btn-sm">← Profil</a>
    </div>

    {{-- Summary strip --}}
    @php
        $totalDue  = $payments->sum('amount_due');
        $totalPaid = $payments->sum('amount_paid');
        $totalLeft = $payments->sum(fn($p) => $p->amount_remaining);
    @endphp
    <div class="grid grid-cols-3 gap-3">
        <div class="stats-strip-item bg-gray-50 border border-gray-100">
            <div class="stats-strip-value text-gray-900">{{ number_format($totalDue, 0) }} Dh</div>
            <div class="stats-strip-label">Total dû</div>
        </div>
        <div class="stats-strip-item bg-emerald-50 border border-emerald-100">
            <div class="stats-strip-value text-emerald-600">{{ number_format($totalPaid, 0) }} Dh</div>
            <div class="stats-strip-label">Total encaissé</div>
        </div>
        <div class="stats-strip-item {{ $totalLeft > 0 ? 'bg-red-50 border-red-100' : 'bg-gray-50 border-gray-100' }} border">
            <div class="stats-strip-value {{ $totalLeft > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ number_format($totalLeft, 0) }} Dh</div>
            <div class="stats-strip-label">Reste à payer</div>
        </div>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Statut</th>
                        <th>Période</th>
                        <th>Échéance</th>
                        <th>Dû</th>
                        <th>Payé</th>
                        <th>Reste</th>
                        <th>Méthode</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php $pc = \App\Models\Payment::statusColor($payment->status); @endphp
                        <tr>
                            <td><span class="badge badge-{{ $pc }}">{{ ['pending'=>'En attente','partial'=>'Partiel','paid'=>'Payé','overdue'=>'En retard','frozen'=>'Gelé','waived'=>'Annulé'][$payment->status] ?? ucfirst($payment->status) }}</span></td>
                            <td class="text-xs text-gray-500 whitespace-nowrap">
                                {{ $payment->period_start->format('d/m') }} – {{ $payment->period_end->format('d/m/Y') }}
                            </td>
                            <td class="text-xs whitespace-nowrap {{ $payment->is_overdue ? 'text-red-500 font-medium' : 'text-gray-500' }}">
                                {{ $payment->due_date->format('d/m/Y') }}
                                @if($payment->is_overdue)
                                    <span class="block text-red-400">{{ $payment->days_overdue }}j retard</span>
                                @endif
                            </td>
                            <td class="text-sm font-semibold whitespace-nowrap">{{ number_format($payment->amount_due, 0) }} Dh</td>
                            <td class="text-sm text-emerald-600 whitespace-nowrap">{{ number_format($payment->amount_paid, 0) }} Dh</td>
                            <td class="text-sm whitespace-nowrap {{ $payment->amount_remaining > 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
                                {{ number_format($payment->amount_remaining, 0) }} Dh
                            </td>
                            <td class="text-xs text-gray-500">{{ isset($payment->method) ? (['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile','cheque'=>'Chèque'][$payment->method] ?? ucfirst($payment->method)) : '—' }}</td>
                            <td>
                                <div class="flex items-center gap-1">
                                    @if(!in_array($payment->status, ['paid', 'waived', 'frozen']))
                                        <button @click="openCollect({
                                                    id:        '{{ $payment->id }}',
                                                    due:       {{ $payment->amount_due }},
                                                    paid:      {{ $payment->amount_paid }},
                                                    remaining: {{ $payment->amount_remaining }}
                                                })"
                                                class="btn-success btn-xs">Payer</button>
                                    @endif
                                    <a href="{{ route('payments.show', $payment) }}" class="btn-ghost btn-xs">Voir</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-gray-400 text-sm">Aucun paiement enregistré</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Collect dialog --}}
    <div x-show="collectDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="collectDialog=false">
        <div class="modal-box max-w-md" @click.stop>
            <div class="modal-header">
                <div>
                    <h3 class="font-semibold text-gray-900">Encaisser le paiement</h3>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $student->full_name }}</p>
                </div>
                <button @click="collectDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <template x-if="collectDialog">
                <form method="POST" :action="'/payments/'+collectPayment.id+'/collect'">
                    @csrf
                    @method('PATCH')
                    <div class="modal-body space-y-4">

                        <div class="grid grid-cols-3 gap-3 p-3 bg-gray-50 rounded-lg text-center text-xs">
                            <div>
                                <p class="font-semibold text-gray-900" x-text="collectPayment.due + ' Dh'"></p>
                                <p class="text-gray-500">Montant dû</p>
                            </div>
                            <div>
                                <p class="font-semibold text-emerald-600" x-text="collectPayment.paid + ' Dh'"></p>
                                <p class="text-gray-500">Déjà payé</p>
                            </div>
                            <div>
                                <p class="font-semibold text-red-600" x-text="collectPayment.remaining + ' Dh'"></p>
                                <p class="text-gray-500">Reste</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="form-group mb-0">
                                <label class="form-label">Montant encaissé (Dh)</label>
                                <input type="number" name="amount_paid" class="form-input"
                                       x-model="collectForm.amount_paid" min="0" step="0.01" required autofocus>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Méthode</label>
                                <select name="method" class="form-select" x-model="collectForm.method">
                                    <option value="cash">Espèces</option>
                                    <option value="bank">Virement</option>
                                    <option value="mobile">Mobile</option>
                                    <option value="cheque">Chèque</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-textarea" rows="2"
                                      x-model="collectForm.notes" placeholder="Note optionnelle…"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" @click="collectDialog=false" class="btn-secondary btn-sm">Annuler</button>
                        <button type="submit" class="btn-success btn-sm">Encaisser</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
</x-layouts.app>
