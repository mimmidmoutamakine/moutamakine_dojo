<x-layouts.app title="Paiement">
<div class="max-w-2xl mx-auto space-y-5">

    @php
        $pc = \App\Models\Payment::statusColor($payment->status);
        $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
        $heroGrad = $avatarGrads[ord($payment->student?->full_name[0] ?? 'A') % count($avatarGrads)];
        $pctPaid = $payment->amount_due > 0 ? min(100, $payment->amount_paid / $payment->amount_due * 100) : 0;
    @endphp

    {{-- Hero --}}
    <div class="card overflow-hidden">
        <div class="h-1.5 w-full" style="background: {{ $heroGrad }};"></div>
        <div class="p-5 flex items-center gap-4 flex-wrap">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold shadow-md flex-shrink-0"
                 style="background: {{ $heroGrad }};">
                {{ substr($payment->student?->full_name ?? '?', 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route('students.show', $payment->student) }}"
                       class="text-lg font-bold text-gray-900 hover:text-blue-600 transition-colors">
                        {{ $payment->student?->full_name }}
                    </a>
                    <span class="badge badge-{{ $pc }}">{{ ['pending'=>'En attente','partial'=>'Partiel','paid'=>'Payé','overdue'=>'En retard','frozen'=>'Gelé','waived'=>'Annulé'][$payment->status] ?? ucfirst($payment->status) }}</span>
                    @if($payment->is_overdue)
                        <span class="text-xs font-semibold text-red-600 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">
                            {{ $payment->days_overdue }}j retard
                        </span>
                    @endif
                </div>
                @if($payment->group)
                    <a href="{{ route('groups.show', $payment->group) }}"
                       class="text-sm text-gray-500 hover:text-blue-600 mt-0.5 inline-block">
                        Groupe {{ $payment->group->code }}
                    </a>
                @endif
            </div>
            <div class="text-right flex-shrink-0">
                <p class="text-2xl font-bold text-gray-900">{{ number_format($payment->amount_due, 0) }} Dh</p>
                <p class="text-xs text-gray-400">Montant dû</p>
            </div>
            <div class="flex gap-2 w-full sm:w-auto">
                <a href="{{ route('payments.edit', $payment) }}" class="btn-secondary btn-sm">Modifier</a>
                <a href="{{ route('payments.index') }}" class="btn-secondary btn-sm">← Retour</a>
            </div>
        </div>
    </div>

    {{-- Payment details --}}
    <div class="card">
        <div class="card-body">

            {{-- Progress bar --}}
            <div class="mb-5">
                <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                    <span>Payé : <strong class="text-emerald-600">{{ number_format($payment->amount_paid, 0) }} Dh</strong></span>
                    <span>Reste : <strong class="{{ $payment->amount_remaining > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ number_format($payment->amount_remaining, 0) }} Dh</strong></span>
                </div>
                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-2 rounded-full transition-all duration-500 {{ $pctPaid >= 100 ? 'bg-emerald-400' : 'bg-blue-400' }}"
                         style="width: {{ $pctPaid }}%;"></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-1">{{ round($pctPaid) }}% réglé</p>
            </div>

            {{-- Details grid --}}
            <div class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                @if($payment->period_start)
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Période</p>
                        <p class="font-medium">{{ $payment->period_start->format('d/m/Y') }} → {{ $payment->period_end?->format('d/m/Y') }}</p>
                    </div>
                @endif
                <div>
                    <p class="text-xs text-gray-400 mb-0.5">Échéance</p>
                    <p class="font-medium {{ $payment->is_overdue ? 'text-red-600' : '' }}">
                        {{ $payment->due_date->format('d/m/Y') }}
                    </p>
                </div>
                @if($payment->method)
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Méthode</p>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                            {{ ['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile','cheque'=>'Chèque'][$payment->method] ?? ucfirst($payment->method) }}
                        </span>
                    </div>
                @endif
                @if($payment->pack)
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Pack</p>
                        <p class="font-medium">{{ $payment->pack->label }}</p>
                    </div>
                @endif
                @if($payment->coupon)
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Coupon</p>
                        <p class="font-medium">
                            <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">{{ $payment->coupon->code }}</code>
                            <span class="text-emerald-600 ml-1">−{{ number_format($payment->coupon_discount ?? 0,0) }} Dh</span>
                        </p>
                    </div>
                @endif
                @if($payment->notes)
                    <div class="col-span-2 pt-3 border-t border-gray-100">
                        <p class="text-xs text-gray-400 mb-0.5">Notes</p>
                        <p class="text-gray-700">{{ $payment->notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Quick collect action — updates THIS payment record, does NOT create a duplicate --}}
    @if(in_array($payment->status, ['pending','partial','overdue']))
    <div class="card">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-emerald-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Encaisser ce paiement</h3>
            </div>
            <div class="text-xs text-gray-400">Reste : <strong class="text-red-600">{{ number_format($payment->amount_remaining, 0) }} Dh</strong></div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('payments.collect', $payment) }}" class="flex flex-wrap gap-3 items-end">
                @csrf
                @method('PATCH')
                <div>
                    <label class="form-label text-xs">Montant encaissé (Dh)</label>
                    <input type="number" name="amount_paid" value="{{ $payment->amount_remaining }}"
                           class="form-input w-32" step="0.01" min="0" required>
                </div>
                <div>
                    <label class="form-label text-xs">Méthode</label>
                    <select name="method" class="form-select w-36">
                        @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile','cheque'=>'Chèque'] as $v=>$l)
                            <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Notes (optionnel)</label>
                    <input type="text" name="notes" class="form-input w-48" placeholder="…">
                </div>
                <button type="submit" class="btn-success flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Encaisser
                </button>
            </form>
        </div>
    </div>
    @endif

</div>
</x-layouts.app>
