<x-layouts.app title="Salaires — {{ $teacher->full_name }}">
<div class="space-y-5">

    @php
        $grads        = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
        $heroGrad     = $grads[ord($teacher->full_name[0] ?? 'A') % count($grads)];
        $isPercentage = $teacher->salary_model === 'percentage';

        $totalEarned    = $currentMonth->sum('earned');
        $totalPaidMonth = $currentMonth->sum('paid');
        $totalRemaining = $currentMonth->sum('remaining');
    @endphp

    {{-- Hero --}}
    <div class="card overflow-hidden">
        <div class="h-1 w-full" style="background: {{ $heroGrad }};"></div>
        <div class="p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold shadow-md"
                 style="background: {{ $heroGrad }};">
                {{ substr($teacher->full_name, 0, 1) }}
            </div>
            <div class="flex-1">
                <h1 class="text-lg font-bold text-gray-900">Salaires — {{ $teacher->full_name }}</h1>
                <div class="flex items-center gap-3 mt-0.5 flex-wrap text-sm text-gray-500">
                    <span>Modèle : <span class="font-medium text-gray-700">{{ $isPercentage ? 'Pourcentage du CA' : 'Salaire fixe mensuel' }}</span></span>
                    <span>Total payé : <span class="font-semibold text-emerald-600">{{ number_format($totalPaid, 0) }} Dh</span></span>
                </div>
            </div>
            <a href="{{ route('teachers.show', $teacher) }}" class="btn-secondary btn-sm flex-shrink-0">← Profil</a>
        </div>
    </div>

    {{-- ── Salaire du mois (groupes + taux + calcul + paiements étudiants) ── --}}
    <div class="card {{ $totalRemaining > 0 ? 'ring-2 ring-amber-200' : '' }}">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg {{ $totalRemaining > 0 ? 'bg-amber-500' : 'bg-emerald-500' }} flex items-center justify-center">
                    @if($totalRemaining > 0)
                        <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    @else
                        <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                    @endif
                </div>
                <h3 class="font-semibold text-sm">{{ now()->translatedFormat('F Y') }}</h3>
                @if($compensations->count() < $activeGroups->count())
                    <span class="text-xs font-medium text-red-600 bg-red-50 border border-red-200 px-2 py-0.5 rounded-md">
                        {{ $activeGroups->count() - $compensations->count() }} taux manquant(s)
                    </span>
                @endif
            </div>
            @if($totalRemaining > 0)
                <span class="text-xs font-semibold text-amber-600 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                    {{ number_format($totalRemaining, 0) }} Dh à payer
                </span>
            @elseif($totalEarned > 0)
                <span class="text-xs font-semibold text-emerald-600">Soldé ✓</span>
            @endif
        </div>

        @if($activeGroups->isEmpty())
            <div class="px-5 py-8 text-center text-sm text-gray-400">
                Aucun groupe actif assigné à ce professeur.
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($activeGroups as $group)
                    @php
                        $comp          = $compensations->get($group->id);
                        $row           = $currentMonth->firstWhere('group.id', $group->id);
                        $groupStudents = $enrolledStudents->get($group->id, collect());
                        $groupExcl     = $exclusions->get($group->id, collect());   // keyed by student_id

                        // Classify students
                        $counted = $groupStudents->filter(function($s) use ($comp, $groupExcl) {
                            if ($groupExcl->has($s->id)) return false;   // manually excluded
                            if ($s->status === 'paused' && $comp?->exclude_paused) return false;
                            return true;
                        });
                        $paidCount   = $counted->filter(fn($s) => $monthPayments->has($s->id) && $monthPayments[$s->id]->amount_paid >= $monthPayments[$s->id]->amount_due)->count();
                        $unpaidCount = $counted->count() - $paidCount;
                        $totalUnpaidAmount = $counted->filter(fn($s) => !($monthPayments->has($s->id) && $monthPayments[$s->id]->amount_paid >= $monthPayments[$s->id]->amount_due))->count() * $group->monthly_price;
                    @endphp
                    <div x-data="{ showStudents: false }">

                        {{-- Main row --}}
                        <div class="px-5 py-3.5 flex items-center gap-3 flex-wrap">

                            {{-- Group --}}
                            <div class="w-28 flex-shrink-0">
                                <a href="{{ route('groups.show', $group) }}"
                                   class="text-sm font-semibold text-gray-800 hover:text-blue-600">{{ $group->code }}</a>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $group->language }} {{ $group->level }}</p>
                            </div>

                            {{-- Calculation detail --}}
                            <div class="flex-1 min-w-0">
                                <div class="text-xs text-gray-500">
                                    @if($comp)
                                        {{ $row['detail'] ?? ($isPercentage ? ($comp->percentage.'% des inscrits') : (number_format($comp->amount,0).' Dh / mois')) }}
                                    @else
                                        <span class="text-red-500 font-medium">Taux non configuré</span>
                                    @endif
                                </div>
                                {{-- Paid / unpaid mini-bar --}}
                                @if($counted->isNotEmpty())
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[10px] text-emerald-600 font-medium">{{ $paidCount }} payé{{ $paidCount > 1 ? 's' : '' }}</span>
                                        @if($unpaidCount > 0)
                                            <span class="text-[10px] text-red-500 font-medium">{{ $unpaidCount }} en attente</span>
                                            <span class="text-[10px] text-red-400">({{ number_format($totalUnpaidAmount, 0) }} Dh manquants)</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            {{-- Earned / paid / remaining --}}
                            @if($row)
                                <div class="text-right flex-shrink-0 text-sm">
                                    <span class="font-bold text-gray-800">{{ number_format($row['earned'], 0) }} Dh</span>
                                    @if($row['paid'] > 0)
                                        <span class="text-xs text-emerald-600 ml-1">− {{ number_format($row['paid'], 0) }}</span>
                                    @endif
                                </div>
                                <div class="w-20 text-right flex-shrink-0">
                                    @if($row['remaining'] > 0)
                                        <span class="badge-yellow">{{ number_format($row['remaining'], 0) }} Dh</span>
                                    @else
                                        <span class="text-xs text-emerald-600 font-medium">✓</span>
                                    @endif
                                </div>
                            @endif

                            {{-- Inline rate edit --}}
                            <form method="POST"
                                  action="{{ route('teachers.compensation.save', [$teacher, $group]) }}"
                                  class="flex items-center gap-1.5 flex-shrink-0">
                                @csrf
                                @if($isPercentage)
                                    <input type="number" name="percentage" step="0.1" min="0" max="100"
                                           value="{{ $comp?->percentage }}"
                                           class="form-input w-20 text-xs py-1" placeholder="%" required>
                                @else
                                    <input type="number" name="amount" step="1" min="0"
                                           value="{{ $comp ? (int)$comp->amount : '' }}"
                                           class="form-input w-24 text-xs py-1" placeholder="Dh/ét." required>
                                @endif
                                <button type="submit" class="btn-secondary btn-xs">
                                    {{ $comp ? 'Maj' : 'Définir' }}
                                </button>
                            </form>

                            {{-- Exclude-paused toggle — its own auto-submit form --}}
                            @if($comp)
                                <form method="POST"
                                      action="{{ route('teachers.compensation.exclude_paused', [$teacher, $group]) }}"
                                      x-ref="excludeForm{{ $group->id }}">
                                    @csrf
                                    <label class="flex items-center gap-1.5 text-xs cursor-pointer select-none
                                                  {{ $comp->exclude_paused ? 'text-amber-600 font-medium' : 'text-gray-400' }}"
                                           title="Si activé, les étudiants en pause ne comptent pas dans le calcul du salaire">
                                        <input type="checkbox" name="exclude_paused" value="1"
                                               class="rounded border-gray-300 text-amber-500 w-3.5 h-3.5"
                                               @checked($comp->exclude_paused)
                                               x-on:change="$el.closest('form').submit()">
                                        Exclure pause
                                    </label>
                                </form>
                            @endif

                            {{-- Students toggle --}}
                            <button type="button" @click="showStudents = !showStudents"
                                    class="btn-ghost btn-xs text-xs text-blue-600 hover:bg-blue-50 flex-shrink-0">
                                <svg class="w-3.5 h-3.5 mr-1 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span x-text="showStudents ? 'Masquer' : '{{ $groupStudents->count() }} étudiant{{ $groupStudents->count() > 1 ? "s" : "" }}'"></span>
                            </button>
                        </div>

                        {{-- ── Students panel ── --}}
                        <div x-show="showStudents" x-collapse class="border-t border-gray-100 bg-gray-50/40">
                            @if($groupStudents->isEmpty())
                                <p class="px-6 py-4 text-xs text-gray-400 italic">Aucun étudiant actif ou en pause.</p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="text-[10px] text-gray-400 uppercase tracking-wide border-b border-gray-200 bg-gray-50">
                                                <th class="px-5 py-2 text-left font-medium">Étudiant</th>
                                                <th class="px-3 py-2 text-left font-medium">Statut</th>
                                                <th class="px-3 py-2 text-center font-medium">Paiement {{ now()->format('M Y') }}</th>
                                                <th class="px-3 py-2 text-right font-medium">Montant</th>
                                                <th class="px-3 py-2 text-center font-medium" title="Inclure dans le calcul du salaire du prof">Dans calcul</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach($groupStudents as $s)
                                                @php
                                                    $isExcluded   = $groupExcl->has($s->id);
                                                    $isExclPaused = $s->status === 'paused' && $comp?->exclude_paused;
                                                    $isOut        = $isExcluded || $isExclPaused;
                                                    $pay          = $monthPayments->get($s->id);
                                                    $hasPaid      = $pay && $pay->amount_paid >= $pay->amount_due;
                                                    $partialPaid  = $pay && $pay->amount_paid > 0 && !$hasPaid;
                                                    $excl         = $groupExcl->get($s->id);
                                                @endphp
                                                <tr class="hover:bg-white transition-colors {{ $isOut ? 'opacity-40' : '' }}">
                                                    {{-- Name --}}
                                                    <td class="px-5 py-2 font-medium text-gray-800 {{ $isOut ? 'line-through' : '' }}">
                                                        {{ $s->full_name }}
                                                        @if($excl?->reason)
                                                            <span class="ml-1 text-gray-400 font-normal italic">· {{ $excl->reason }}</span>
                                                        @endif
                                                    </td>

                                                    {{-- Status --}}
                                                    <td class="px-3 py-2">
                                                        @if($s->status === 'paused')
                                                            <span class="badge-yellow text-[10px]">Pause</span>
                                                        @else
                                                            <span class="badge-green text-[10px]">Actif</span>
                                                        @endif
                                                    </td>

                                                    {{-- Payment status --}}
                                                    <td class="px-3 py-2 text-center">
                                                        @if($hasPaid)
                                                            <span class="inline-flex items-center gap-1 text-emerald-600 font-medium">
                                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                                Payé
                                                            </span>
                                                        @elseif($partialPaid)
                                                            <span class="badge-yellow text-[10px]">Partiel</span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1 text-red-500 font-medium">
                                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                                                Pas payé
                                                            </span>
                                                        @endif
                                                    </td>

                                                    {{-- Amount --}}
                                                    <td class="px-3 py-2 text-right text-gray-600">
                                                        @if($pay)
                                                            {{ number_format($pay->amount_paid, 0) }} / {{ number_format($pay->amount_due, 0) }} Dh
                                                        @else
                                                            <span class="text-gray-400">0 / {{ number_format($group->monthly_price, 0) }} Dh</span>
                                                        @endif
                                                    </td>

                                                    {{-- Include / exclude toggle --}}
                                                    <td class="px-3 py-2 text-center">
                                                        @if($isExclPaused)
                                                            <span class="text-[10px] text-gray-400 italic">pause glob.</span>
                                                        @else
                                                            <form method="POST" action="{{ route('teachers.exclusion.toggle', $teacher) }}">
                                                                @csrf
                                                                <input type="hidden" name="group_id"   value="{{ $group->id }}">
                                                                <input type="hidden" name="student_id" value="{{ $s->id }}">
                                                                <button type="submit"
                                                                        class="inline-flex items-center gap-1 text-[10px] font-medium rounded-md px-2 py-0.5 border transition-colors
                                                                               {{ $isExcluded
                                                                                    ? 'bg-red-50 border-red-200 text-red-600 hover:bg-red-100'
                                                                                    : 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100' }}"
                                                                        title="{{ $isExcluded ? 'Cliquer pour réintégrer dans le calcul' : 'Cliquer pour exclure du calcul' }}">
                                                                    @if($isExcluded)
                                                                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                                                        Exclu
                                                                    @else
                                                                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                                        Inclus
                                                                    @endif
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>

                                        {{-- Summary footer --}}
                                        <tfoot class="border-t-2 border-gray-200 bg-gray-50">
                                            <tr>
                                                <td colspan="5" class="px-5 py-2.5">
                                                    @php
                                                        $base       = $counted->count() * $group->monthly_price;
                                                        $paidAmt    = $counted->sum(fn($s) => $monthPayments->get($s->id)?->amount_paid ?? 0);
                                                        $unpaidAmt  = $base - $paidAmt;
                                                        $teacherCut = $isPercentage && $comp?->percentage
                                                                        ? $base * $comp->percentage / 100
                                                                        : ($comp?->amount ?? 0);
                                                    @endphp
                                                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs">
                                                        <span class="font-semibold text-gray-700">
                                                            {{ $counted->count() }} étudiant{{ $counted->count() > 1 ? 's' : '' }} comptabilisés
                                                        </span>
                                                        <span class="text-emerald-600">
                                                            <svg class="w-3 h-3 inline mb-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                            {{ $paidCount }} payé{{ $paidCount > 1 ? 's' : '' }} · {{ number_format($paidAmt, 0) }} Dh encaissés
                                                        </span>
                                                        @if($unpaidCount > 0)
                                                            <span class="text-red-500">
                                                                <svg class="w-3 h-3 inline mb-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                                {{ $unpaidCount }} en attente · {{ number_format($unpaidAmt, 0) }} Dh manquants
                                                            </span>
                                                        @endif
                                                        <span class="ml-auto font-bold text-gray-800">
                                                            Salaire prof : {{ number_format($teacherCut, 0) }} Dh
                                                            @if($isPercentage && $comp?->percentage)
                                                                <span class="font-normal text-gray-400">({{ $comp->percentage }}%)</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @endif
                        </div>

                    </div>
                @endforeach
            </div>

            {{-- Total row --}}
            @if($totalEarned > 0)
            <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex items-center justify-between flex-wrap gap-2">
                <span class="text-sm font-semibold text-gray-700">Total du mois</span>
                <div class="flex items-center gap-5 text-sm flex-wrap">
                    <span class="text-gray-500">Gagné : <span class="font-bold text-gray-800">{{ number_format($totalEarned, 0) }} Dh</span></span>
                    @if($totalPaidMonth > 0)
                        <span class="text-gray-500">Payé : <span class="font-bold text-emerald-600">{{ number_format($totalPaidMonth, 0) }} Dh</span></span>
                    @endif
                    @if($totalRemaining > 0)
                        <span class="text-gray-500">Reste : <span class="font-bold text-amber-600">{{ number_format($totalRemaining, 0) }} Dh</span></span>
                    @endif
                </div>
            </div>
            @endif
        @endif
    </div>

    {{-- ── Payment form (only when something to pay) ── --}}
    @if($totalRemaining > 0)
    <div class="card">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-emerald-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Enregistrer le paiement</h3>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('teachers.pay', $teacher) }}" class="flex flex-wrap gap-3 items-end">
                @csrf
                <div>
                    <label class="form-label text-xs">Montant (Dh)</label>
                    <input type="number" name="amount" class="form-input w-36 font-semibold text-base"
                           step="0.01" min="0" required value="{{ $totalRemaining }}">
                    <p class="text-xs text-gray-400 mt-1">Calculé automatiquement — modifiable</p>
                </div>
                <div>
                    <label class="form-label text-xs">Méthode</label>
                    <select name="method" class="form-select w-36">
                        @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile'] as $v=>$l)
                            <option value="{{ $v }}" @selected($teacher->payment_method === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Mois concerné</label>
                    <input type="month" name="period_month" value="{{ now()->format('Y-m') }}" class="form-input w-36">
                </div>
                <div class="flex-1 min-w-44">
                    <label class="form-label text-xs">Notes</label>
                    <input type="text" name="notes" class="form-input" placeholder="Optionnel…">
                </div>
                <button type="submit" class="btn-primary flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Confirmer le paiement
                </button>
            </form>
        </div>
    </div>
    @endif

    {{-- ── Monthly history ── --}}
    @if(collect($monthlyHistory)->sum('total_earned') > 0)
    <div class="card">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-blue-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Récapitulatif (6 mois)</h3>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-xs text-gray-500 uppercase tracking-wide">
                        <th class="px-5 py-3 text-left font-medium">Mois</th>
                        <th class="px-5 py-3 text-left font-medium">Détail</th>
                        <th class="px-5 py-3 text-right font-medium">Gagné</th>
                        <th class="px-5 py-3 text-right font-medium">Payé</th>
                        <th class="px-5 py-3 text-right font-medium">Reste</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($monthlyHistory as $entry)
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-700 whitespace-nowrap align-top">
                                {{ $entry['month']->translatedFormat('M Y') }}
                            </td>
                            <td class="px-5 py-3 align-top">
                                @if($entry['rows']->isEmpty())
                                    <span class="text-xs text-gray-400 italic">—</span>
                                @else
                                    <div class="space-y-0.5">
                                        @foreach($entry['rows'] as $r)
                                            <div class="text-xs">
                                                <span class="font-semibold text-gray-700">{{ $r['group']->code ?? '—' }}</span>
                                                <span class="text-gray-400 ml-1">{{ $r['detail'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-gray-800 whitespace-nowrap align-top">
                                {{ number_format($entry['total_earned'], 0) }} Dh
                            </td>
                            <td class="px-5 py-3 text-right text-emerald-600 font-medium whitespace-nowrap align-top">
                                {{ number_format($entry['total_paid'], 0) }} Dh
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap align-top">
                                @if($entry['total_remaining'] > 0)
                                    <span class="badge-yellow">{{ number_format($entry['total_remaining'], 0) }} Dh</span>
                                @else
                                    <span class="text-xs text-emerald-600 font-medium">✓</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-gray-200">
                    <tr class="bg-gray-50">
                        <td colspan="2" class="px-5 py-3 text-xs font-semibold text-gray-600 uppercase">Total (6 mois)</td>
                        <td class="px-5 py-3 text-right font-bold text-gray-800">{{ number_format(collect($monthlyHistory)->sum('total_earned'), 0) }} Dh</td>
                        <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ number_format(collect($monthlyHistory)->sum('total_paid'), 0) }} Dh</td>
                        <td class="px-5 py-3 text-right font-bold text-amber-600">{{ number_format(collect($monthlyHistory)->sum('total_remaining'), 0) }} Dh</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    {{-- ── Payment history ── --}}
    <div class="card">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-gray-400 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Historique des paiements</h3>
            </div>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($teacherPayments as $payment)
                <div class="px-5 py-3.5 flex items-center gap-4 hover:bg-gray-50/60 transition-colors">
                    <div class="flex-shrink-0 w-24 text-right">
                        <p class="text-sm font-medium text-gray-700">{{ $payment->paid_at?->format('d/m/Y') ?? '—' }}</p>
                        @if($payment->period_month)
                            <p class="text-[10px] text-gray-400 mt-0.5">{{ $payment->period_month->format('M Y') }}</p>
                        @endif
                    </div>
                    <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-md flex-shrink-0">
                        {{ $payment->group?->code ?? '—' }}
                    </span>
                    <span class="text-base font-bold text-emerald-600 flex-1">
                        {{ number_format($payment->amount, 0) }} Dh
                    </span>
                    <span class="flex-shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                        {{ ucfirst($payment->method ?? 'Cash') }}
                    </span>
                    @if($payment->notes)
                        <span class="text-xs text-gray-400 italic truncate max-w-32 flex-shrink-0">{{ $payment->notes }}</span>
                    @endif
                </div>
            @empty
                <div class="py-10 text-center">
                    <p class="text-sm text-gray-400">Aucun paiement enregistré</p>
                </div>
            @endforelse
        </div>
        @if($teacherPayments->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $payments->links() }}</div>
        @endif
    </div>

</div>
</x-layouts.app>
