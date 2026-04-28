<x-layouts.app title="Paiements">

<div class="space-y-5" x-data="{
    {{-- ── Collect existing payment ── --}}
    collectDialog: false,
    collectPayment: {},
    collectForm: { amount_paid: '', method: 'cash', coupon_code: '', notes: '' },
    collectCouponMsg: '', collectCouponValid: false,
    openCollect(p) {
        this.collectPayment = p;
        this.collectForm = { amount_paid: p.remaining, method: 'cash', coupon_code: '', notes: '' };
        this.collectCouponMsg = ''; this.collectCouponValid = false;
        this.collectDialog = true;
    },
    async checkCollectCoupon() {
        if (!this.collectForm.coupon_code) return;
        const r = await fetch('/ajax/coupon/'+this.collectForm.coupon_code);
        const d = await r.json();
        this.collectCouponMsg = d.message || ''; this.collectCouponValid = d.valid;
    },

    {{-- ── Create new payment ── --}}
    newDialog: false,
    newForm: { student_id:'', amount_paid:'', method:'cash', period_start:'', period_end:'', due_date:'', notes:'', coupon_code:'', completion_deadline:'' },
    newCouponMsg: '', newCouponValid: false,
    async checkNewCoupon() {
        if (!this.newForm.coupon_code) return;
        const r = await fetch('/ajax/coupon/'+this.newForm.coupon_code);
        const d = await r.json();
        this.newCouponMsg = d.message || ''; this.newCouponValid = d.valid;
    },
    fillNewDefaults(select) {
        const opt = select.options[select.selectedIndex];
        const price = opt.dataset.price;
        const today = new Date();
        const y = today.getFullYear(), m = today.getMonth();
        const pad = n => String(n).padStart(2, '0');
        const first = `${y}-${pad(m+1)}-01`;
        const last = new Date(y, m+1, 0);
        this.newForm.period_start = first;
        this.newForm.period_end   = `${y}-${pad(m+1)}-${pad(last.getDate())}`;
        this.newForm.due_date     = first;
        if (price) this.newForm.amount_paid = price;
    },

    {{-- ── Freeze ── --}}
    freezeDialog: false,
    freezePayment: {},
    freezeForm: { sessions_consumed: 0, consumed_amount: 0, reason: '' },
    openFreeze(p) { this.freezePayment = p; this.freezeForm = { sessions_consumed:0, consumed_amount:0, reason:'' }; this.freezeDialog = true; },
}">

    <div class="page-header">
        <div>
            <h1 class="page-title">Paiements</h1>
            <p class="page-subtitle">Abonnements et suivi des paiements</p>
        </div>
        <button @click="newDialog=true" class="btn-primary btn-sm">+ Nouveau paiement</button>
    </div>

    {{-- Stats strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        @php
            $sc = [
                ['l'=>"Dûs auj.",   'v'=>$stats['due_today'],                                      'c'=>'blue',   'bg'=>'bg-blue-50',
                 'p'=>['due_from'=>$today->toDateString(), 'due_to'=>$today->toDateString()]],
                ['l'=>'Dans 3j',    'v'=>$stats['due_soon'],                                       'c'=>'indigo', 'bg'=>'bg-indigo-50',
                 'p'=>['due_from'=>$today->copy()->addDay()->toDateString(), 'due_to'=>$today->copy()->addDays(3)->toDateString()]],
                ['l'=>'En retard',  'v'=>$stats['overdue'],                                        'c'=>'red',    'bg'=>'bg-red-50',
                 'p'=>['status'=>'overdue']],
                ['l'=>'>3j retard', 'v'=>$stats['overdue_3d'],                                     'c'=>'red',    'bg'=>'bg-red-50',
                 'p'=>['status'=>'overdue', 'due_to'=>$today->copy()->subDays(3)->toDateString()]],
                ['l'=>'Partiels',   'v'=>$stats['partial'],                                        'c'=>'amber',  'bg'=>'bg-amber-50',
                 'p'=>['status'=>'partial']],
                ['l'=>'Ce mois',    'v'=>number_format($stats['collected_month'],0,',',' ').' Dh', 'c'=>'green',  'bg'=>'bg-emerald-50',
                 'p'=>['show_all'=>1]],
            ];
        @endphp
        @foreach($sc as $s)
            <a href="{{ route('payments.index', $s['p']) }}"
               class="stats-strip-item {{ $s['bg'] }} border border-gray-100/50 hover:shadow-md transition-all hover:-translate-y-0.5">
                <div class="stats-strip-value text-{{ $s['c'] }}-600">{{ $s['v'] }}</div>
                <div class="stats-strip-label">{{ $s['l'] }}</div>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <div class="flex-1 min-w-48">
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-input" placeholder="Nom étudiant…">
        </div>
        <select name="group_id" class="form-select w-36">
            <option value="">Tous les groupes</option>
            @foreach(\App\Models\Group::orderBy('code')->get() as $g)
                <option value="{{ $g->id }}" @selected(request('group_id') == $g->id)>{{ $g->code }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select w-40">
            <option value="">Tous statuts</option>
            @foreach(['pending'=>'En attente','partial'=>'Partiel','overdue'=>'En retard','frozen'=>'Gelé','paid'=>'Payé'] as $v=>$l)
                <option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>
            @endforeach
        </select>
        <input type="date" name="due_from" value="{{ request('due_from') }}" class="form-input w-36">
        <input type="date" name="due_to"   value="{{ request('due_to') }}"   class="form-input w-36">
        <button type="submit" class="btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('payments.index') }}" class="btn-secondary btn-sm">Reset</a>
        <a href="{{ route('payments.index', ['show_all'=>1]) }}" class="btn-ghost btn-sm text-xs">Voir tous</a>
    </form>

    {{-- Table --}}
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Groupe</th>
                        <th>Période</th>
                        <th>Échéance</th>
                        <th>Statut</th>
                        <th>Dû</th>
                        <th>Payé</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $color = \App\Models\Payment::statusColor($payment->status);
                            $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
                            $ag = $avatarGrads[ord($payment->student->full_name[0] ?? 'A') % count($avatarGrads)];
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-bold shadow-sm flex-shrink-0"
                                         style="background: {{ $ag }};">
                                        {{ substr($payment->student->full_name, 0, 1) }}
                                    </div>
                                    <a href="{{ route('students.show', $payment->student_id) }}"
                                       class="font-medium text-gray-900 hover:text-blue-600 text-sm">
                                        {{ $payment->student->full_name }}
                                    </a>
                                </div>
                            </td>
                            <td><span class="badge-gray">{{ $payment->group?->code ?? '—' }}</span></td>
                            <td class="text-xs text-gray-500 whitespace-nowrap">
                                {{ $payment->period_start->format('d/m') }} – {{ $payment->period_end->format('d/m/Y') }}
                            </td>
                            <td>
                                <p class="text-sm {{ $payment->is_overdue ? 'text-red-600 font-medium' : 'text-gray-700' }} whitespace-nowrap">
                                    {{ $payment->due_date->format('d/m/Y') }}
                                </p>
                                @if($payment->is_overdue)
                                    <p class="text-xs text-red-500">{{ $payment->days_overdue }}j retard</p>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $color }}">{{ ['pending'=>'En attente','partial'=>'Partiel','paid'=>'Payé','overdue'=>'En retard','frozen'=>'Gelé','waived'=>'Annulé'][$payment->status] ?? ucfirst($payment->status) }}</span></td>
                            <td class="font-medium whitespace-nowrap">{{ number_format($payment->amount_due, 0) }} Dh</td>
                            <td class="whitespace-nowrap">
                                <span class="{{ $payment->amount_paid > 0 ? 'text-emerald-600 font-medium' : 'text-gray-400' }}">
                                    {{ number_format($payment->amount_paid, 0) }} Dh
                                </span>
                                @if($payment->amount_remaining > 0)
                                    <p class="text-xs text-gray-400">reste {{ number_format($payment->amount_remaining, 0) }}</p>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center gap-1">
                                    {{-- Collect --}}
                                    @if(!in_array($payment->status, ['paid','waived','frozen']))
                                        <button @click="openCollect({
                                                    id:        '{{ $payment->id }}',
                                                    student:   '{{ addslashes($payment->student->full_name) }}',
                                                    group:     '{{ $payment->group?->code ?? '—' }}',
                                                    period:    '{{ $payment->period_start->format('d/m') }} – {{ $payment->period_end->format('d/m/Y') }}',
                                                    due:       {{ $payment->amount_due }},
                                                    paid:      {{ $payment->amount_paid }},
                                                    remaining: {{ $payment->amount_remaining }}
                                                })"
                                                class="btn-success btn-xs">
                                            Payer
                                        </button>
                                    @endif

                                    {{-- WhatsApp --}}
                                    @if($payment->student->whatsapp_number && !in_array($payment->status, ['paid','waived','frozen']))
                                        @php $wa = \App\Helpers\WhatsApp::paymentReminderUrl($payment->student, $payment); @endphp
                                        <a href="{{ $wa['url'] }}" target="_blank" class="{{ $wa['css'] }} btn-xs" title="WhatsApp">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        </a>
                                    @endif

                                    {{-- Freeze --}}
                                    @if(in_array($payment->status, ['partial','pending','overdue']))
                                        <button @click="openFreeze({ id: '{{ $payment->id }}' })"
                                                class="btn-ghost btn-xs text-indigo-600" title="Geler">❄</button>
                                    @endif

                                    {{-- Edit --}}
                                    <a href="{{ route('payments.edit', $payment) }}"
                                       class="btn-ghost btn-xs text-gray-400" title="Modifier">✏</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <p class="text-sm font-medium text-gray-500">Aucun paiement en attente</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $payments->links() }}</div>
        @endif
    </div>

    {{-- ═══ COLLECT DIALOG (mark existing payment as paid) ═══ --}}
    <div x-show="collectDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="collectDialog=false">
        <div class="modal-box max-w-md" @click.stop>
            <div class="modal-header">
                <div>
                    <h3 class="font-semibold text-gray-900">Encaisser le paiement</h3>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="collectPayment.student + ' · ' + collectPayment.group + ' · ' + collectPayment.period"></p>
                </div>
                <button @click="collectDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <template x-if="collectDialog">
                <form method="POST" :action="'/payments/'+collectPayment.id+'/collect'">
                    @csrf
                    @method('PATCH')
                    <div class="modal-body space-y-4">

                        {{-- Summary bar --}}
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
                            <label class="form-label">Coupon (optionnel)</label>
                            <div class="flex gap-1">
                                <input type="text" name="coupon_code" class="form-input"
                                       x-model="collectForm.coupon_code" placeholder="CODE">
                                <button type="button" @click="checkCollectCoupon()" class="btn-secondary btn-sm">Vérifier</button>
                            </div>
                            <p x-show="collectCouponMsg" x-text="collectCouponMsg"
                               :class="collectCouponValid ? 'text-emerald-600' : 'text-red-500'"
                               class="text-xs mt-1"></p>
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

    {{-- ═══ NEW PAYMENT DIALOG (create from scratch) ═══ --}}
    <div x-show="newDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="newDialog=false">
        <div class="modal-box max-w-lg" @click.stop>
            <div class="modal-header">
                <h3 class="font-semibold text-gray-900">Nouveau paiement</h3>
                <button @click="newDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <form method="POST" action="{{ route('payments.pay') }}">
                @csrf
                <div class="modal-body space-y-4">

                    <div class="form-group mb-0">
                        <label class="form-label">Étudiant</label>
                        <select name="student_id" class="form-select" x-model="newForm.student_id"
                                @change="fillNewDefaults($event.target)" required>
                            <option value="">Sélectionner…</option>
                            @foreach(\App\Models\Student::active()->with('group')->orderBy('full_name')->get() as $s)
                                <option value="{{ $s->id }}"
                                        data-price="{{ (int)($s->group?->monthly_price ?? 0) ?: '' }}">
                                    {{ $s->full_name }} ({{ $s->group?->code ?? '—' }}{{ $s->group?->monthly_price ? ' · '.number_format($s->group->monthly_price,0).' Dh' : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Période début</label>
                            <input type="date" name="period_start" class="form-input" x-model="newForm.period_start" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Période fin</label>
                            <input type="date" name="period_end" class="form-input" x-model="newForm.period_end" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Échéance</label>
                            <input type="date" name="due_date" class="form-input" x-model="newForm.due_date" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Montant payé (Dh)</label>
                            <input type="number" name="amount_paid" class="form-input"
                                   x-model="newForm.amount_paid" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Méthode</label>
                            <select name="method" class="form-select" x-model="newForm.method">
                                <option value="cash">Espèces</option>
                                <option value="bank">Virement</option>
                                <option value="mobile">Mobile</option>
                                <option value="cheque">Chèque</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Coupon (optionnel)</label>
                            <div class="flex gap-1">
                                <input type="text" name="coupon_code" class="form-input"
                                       x-model="newForm.coupon_code" placeholder="CODE">
                                <button type="button" @click="checkNewCoupon()" class="btn-secondary btn-sm">Vérifier</button>
                            </div>
                            <p x-show="newCouponMsg" x-text="newCouponMsg"
                               :class="newCouponValid ? 'text-emerald-600' : 'text-red-500'"
                               class="text-xs mt-1"></p>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label">Deadline partiel <span class="text-gray-400">(si paiement partiel)</span></label>
                        <input type="date" name="completion_deadline" class="form-input" x-model="newForm.completion_deadline">
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2"
                                  x-model="newForm.notes" placeholder="Note optionnelle…"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="newDialog=false" class="btn-secondary btn-sm">Annuler</button>
                    <button type="submit" class="btn-success btn-sm">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ FREEZE DIALOG ═══ --}}
    <div x-show="freezeDialog" class="modal-backdrop" x-transition.opacity @keydown.escape.window="freezeDialog=false">
        <div class="modal-box max-w-md" @click.stop>
            <div class="modal-header">
                <h3 class="font-semibold text-gray-900">❄ Geler le paiement</h3>
                <button @click="freezeDialog=false" class="btn-ghost btn-icon text-gray-400">✕</button>
            </div>
            <template x-if="freezeDialog">
                <form method="POST" :action="'/payments/'+freezePayment.id+'/freeze'">
                    @csrf
                    <div class="modal-body space-y-4">
                        <div class="alert-info">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <p class="text-sm">Indiquez combien de séances ont déjà été consommées. Le reste deviendra un crédit pour l'étudiant.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="form-group mb-0">
                                <label class="form-label">Séances consommées</label>
                                <input type="number" name="sessions_consumed" class="form-input"
                                       x-model="freezeForm.sessions_consumed" min="0" step="0.5">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Montant consommé (Dh)</label>
                                <input type="number" name="consumed_amount" class="form-input"
                                       x-model="freezeForm.consumed_amount" min="0" step="0.01" required>
                                <p class="text-xs text-gray-400 mt-1">Ex : 3 séances × 50 Dh = 150 Dh</p>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">Motif</label>
                            <input type="text" name="reason" class="form-input"
                                   x-model="freezeForm.reason" placeholder="Raison de la pause…">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" @click="freezeDialog=false" class="btn-secondary btn-sm">Annuler</button>
                        <button type="submit" class="btn-primary btn-sm">❄ Geler</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
</x-layouts.app>
