<x-layouts.app title="{{ $student->full_name }}">
<div class="space-y-5">

    {{-- ── Hero card ── --}}
    @php
        $statusColor = \App\Models\Student::statusColor($student->status);
        $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#ef4444,#dc2626)','linear-gradient(135deg,#6366f1,#4f46e5)'];
        $heroGrad    = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
        $totalSessions = $attendanceStats['total'];
        $presentPct    = $totalSessions > 0 ? round($attendanceStats['present'] / $totalSessions * 100) : 0;
    @endphp
    <div class="card overflow-hidden">
        {{-- Subtle color bar at top --}}
        <div class="h-1" style="background: {{ $heroGrad }};"></div>
        <div class="p-5 flex flex-col sm:flex-row sm:items-center gap-4">
            {{-- Avatar --}}
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white text-2xl font-bold flex-shrink-0 shadow-lg"
                 style="background: {{ $heroGrad }};">
                {{ substr($student->full_name, 0, 1) }}
            </div>
            {{-- Info --}}
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <h1 class="text-xl font-bold text-gray-900">{{ $student->full_name }}</h1>
                    <span class="badge badge-{{ $statusColor }}">{{ ['active'=>'Actif','paused'=>'En pause','completed'=>'Terminé','dropped'=>'Abandonné'][$student->status] ?? ucfirst($student->status) }}</span>
                    @if($student->group)
                        <a href="{{ route('groups.show', $student->group) }}" class="badge-blue hover:bg-blue-100 transition-colors">
                            {{ $student->group->code }}
                        </a>
                    @endif
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-400">
                    @if($student->phone)
                        <span class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            {{ $student->phone }}
                        </span>
                    @endif
                    @if($student->enrolled_at)
                        <span class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Inscrit {{ $student->enrolled_at->format('d/m/Y') }}
                        </span>
                    @endif
                    @if($student->age_range)
                        <span>{{ $student->age_range }}</span>
                    @endif
                </div>

                {{-- Attendance mini progress --}}
                @if($totalSessions > 0)
                    <div class="mt-3 flex items-center gap-3">
                        <div class="flex-1 max-w-xs">
                            <div class="flex justify-between text-[10px] text-gray-400 mb-1">
                                <span>Présence</span>
                                <span class="font-semibold text-gray-600">{{ $presentPct }}%</span>
                            </div>
                            <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-1.5 rounded-full transition-all duration-700"
                                     style="width:{{ $presentPct }}%; background: {{ $presentPct >= 80 ? 'linear-gradient(90deg,#10b981,#059669)' : ($presentPct >= 60 ? 'linear-gradient(90deg,#f59e0b,#d97706)' : 'linear-gradient(90deg,#ef4444,#dc2626)') }};"></div>
                            </div>
                        </div>
                        <div class="flex gap-3 text-xs text-gray-500">
                            <span class="text-emerald-600 font-semibold">✓ {{ $attendanceStats['present'] }}</span>
                            <span class="text-red-500">✕ {{ $attendanceStats['absent'] }}</span>
                            <span class="text-amber-500">~ {{ $attendanceStats['late'] }}</span>
                        </div>
                    </div>
                @endif
            </div>
            {{-- Actions --}}
            <div class="flex gap-2 flex-wrap sm:flex-col sm:items-end">
                <a href="{{ route('students.edit', $student) }}" class="btn-secondary btn-sm">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Modifier
                </a>
                <a href="{{ route('students.index') }}" class="btn-ghost btn-sm">← Retour</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Contact info --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Informations</h3></div>
            <div class="card-body space-y-2 text-sm">
                @if($student->email)
                    <div class="flex justify-between"><span class="text-gray-500">Email</span><span>{{ $student->email }}</span></div>
                @endif
                @if($student->whatsapp_number)
                    <div class="flex justify-between">
                        <span class="text-gray-500">WhatsApp</span>
                        <a href="https://wa.me/{{ preg_replace('/\D/','',$student->whatsapp_number) }}" target="_blank" class="text-green-600 hover:underline">{{ $student->whatsapp_number }}</a>
                    </div>
                @endif
                @if($student->age_range)
                    <div class="flex justify-between"><span class="text-gray-500">Âge</span><span>{{ $student->age_range }}</span></div>
                @endif
                @if($student->address)
                    <div><span class="text-gray-500">Adresse</span><p class="text-gray-700 mt-0.5">{{ $student->address }}</p></div>
                @endif
                @if($student->group)
                    <div class="flex justify-between">
                        <span class="text-gray-500">Groupe</span>
                        <a href="{{ route('groups.show', $student->group) }}" class="text-blue-600 hover:underline">{{ $student->group->code }}</a>
                    </div>
                @endif
                @if($frozenBalance > 0)
                    <div class="flex justify-between pt-2 border-t">
                        <span class="text-gray-500">Solde figé</span>
                        <span class="font-semibold text-amber-600">{{ number_format($frozenBalance,0) }} Dh</span>
                    </div>
                @endif
                @if($student->notes)
                    <div class="pt-2 border-t"><p class="text-xs text-gray-500">{{ $student->notes }}</p></div>
                @endif
            </div>

            {{-- Status change --}}
            <div class="px-5 pb-4 border-t border-gray-100 pt-4 space-y-3">
                <form method="POST" action="{{ route('students.status', $student) }}" class="flex gap-2 items-end">
                    @csrf
                    <select name="status" class="form-select flex-1 text-xs">
                        @foreach(['active'=>'Actif','paused'=>'Pause','completed'=>'Terminé','dropped'=>'Abandonné'] as $v=>$l)
                            <option value="{{ $v }}" @selected($student->status===$v)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary btn-sm">Changer</button>
                </form>

                {{-- Transfer group --}}
                <div x-data="{ open: false }">
                    <button @click="open = !open" type="button"
                            class="w-full text-xs text-blue-600 hover:text-blue-800 flex items-center gap-1 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                        Changer de groupe
                    </button>
                    <div x-show="open" x-transition class="mt-2 p-3 bg-blue-50 rounded-lg border border-blue-100">
                        <form method="POST" action="{{ route('students.transfer', $student) }}" class="space-y-2">
                            @csrf
                            <div>
                                <label class="text-xs font-medium text-gray-600 block mb-1">Nouveau groupe</label>
                                <select name="group_id" class="form-select w-full text-xs" required>
                                    <option value="">— Sélectionner —</option>
                                    @foreach(\App\Models\Group::orderBy('code')->get() as $g)
                                        <option value="{{ $g->id }}"
                                            @selected($g->id === $student->group_id)
                                            @if($g->id === $student->group_id) disabled @endif>
                                            {{ $g->code }}
                                            @if($g->level) [{{ $g->level }}] @endif
                                            — {{ $g->teacher?->full_name ?? '—' }}
                                            @if($g->id === $student->group_id) (actuel) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-medium text-gray-600 block mb-1">Note (optionnel)</label>
                                <input type="text" name="note" placeholder="ex: niveau avancé, changement d'horaire…"
                                       class="form-input w-full text-xs">
                            </div>
                            <button type="submit" class="btn-primary btn-sm w-full">Confirmer le transfert</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payments --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-sm">Paiements</h3>
                <a href="{{ route('students.payments', $student) }}" class="btn-secondary btn-xs">Gérer</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($student->payments as $payment)
                    @php $pc = \App\Models\Payment::statusColor($payment->status); @endphp
                    <div class="px-5 py-3">
                        <div class="flex justify-between items-center">
                            <span class="badge badge-{{ $pc }}">{{ ['pending'=>'En attente','partial'=>'Partiel','paid'=>'Payé','overdue'=>'En retard','frozen'=>'Gelé','waived'=>'Annulé'][$payment->status] ?? ucfirst($payment->status) }}</span>
                            <span class="text-sm font-semibold">{{ number_format($payment->amount_due, 0) }} Dh</span>
                        </div>
                        <div class="flex justify-between text-xs text-gray-400 mt-1">
                            <span>Éch. {{ $payment->due_date->format('d/m/Y') }}</span>
                            @if($payment->is_overdue)
                                <span class="text-red-500">{{ $payment->days_overdue }}j retard</span>
                            @elseif($payment->amount_paid > 0)
                                <span>Payé {{ number_format($payment->amount_paid,0) }} Dh</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-xs text-gray-400">Aucun paiement</div>
                @endforelse
            </div>
        </div>

        {{-- Purchases --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-sm">Achats</h3>
                <a href="{{ route('purchases.create', ['student_id' => $student->id]) }}" class="btn-secondary btn-xs">+ Achat</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($student->purchases as $purchase)
                    @php $pc2 = ['paid'=>'green','partial'=>'yellow','unpaid'=>'red'][$purchase->status] ?? 'gray'; @endphp
                    <div class="px-5 py-3">
                        <div class="flex justify-between">
                            <span class="badge badge-{{ $pc2 }}">{{ ['paid'=>'Payé','partial'=>'Partiel','unpaid'=>'Impayé'][$purchase->status] ?? ucfirst($purchase->status) }}</span>
                            <span class="text-sm font-semibold">{{ number_format($purchase->total_amount,0) }} Dh</span>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">{{ $purchase->purchased_at->format('d/m/Y') }} · {{ $purchase->items->count() }} article(s)</p>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-xs text-gray-400">Aucun achat</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Follow-ups --}}
    @php
        $openFus     = $student->followUps->whereNull('resolved_at');
        $resolvedFus = $student->followUps->whereNotNull('resolved_at');
        $fuTypes     = \App\Models\StudentFollowUp::TYPES;
    @endphp
    <div class="card" x-data="{ signalOpen: false }">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <h3 class="font-semibold text-sm">Suivi</h3>
                @if($openFus->count() > 0)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-600 border border-rose-200">
                        {{ $openFus->count() }} ouverte{{ $openFus->count() > 1 ? 's' : '' }}
                    </span>
                @endif
            </div>
            <button @click="signalOpen = !signalOpen" type="button"
                    class="btn-secondary btn-xs gap-1">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6H13l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/>
                </svg>
                Signaler
            </button>
        </div>

        {{-- Signal popover --}}
        <div x-show="signalOpen" x-transition @click.outside="signalOpen = false"
             class="mx-5 mb-4 p-4 bg-amber-50 border border-amber-200 rounded-xl space-y-3">
            <p class="text-xs font-semibold text-amber-800">Signaler une situation</p>
            <form method="POST" action="{{ route('follow-ups.store', $student) }}" class="space-y-2">
                @csrf
                <select name="type" class="form-select w-full text-xs" required>
                    <option value="">— Type de situation —</option>
                    @foreach($fuTypes as $key => $cfg)
                        <option value="{{ $key }}">{{ $cfg['emoji'] }} {{ $cfg['label'] }}</option>
                    @endforeach
                </select>
                <textarea name="note" rows="2" placeholder="Note (optionnel)…"
                          class="form-input w-full text-xs resize-none"></textarea>
                <button type="submit"
                        class="w-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg px-3 py-1.5 transition-colors">
                    Enregistrer
                </button>
            </form>
        </div>

        {{-- Open follow-ups --}}
        @if($openFus->isEmpty())
            <div class="px-5 py-4 text-xs text-gray-400 text-center">Aucune situation ouverte</div>
        @else
            <div class="divide-y divide-gray-50">
                @foreach($openFus as $fu)
                    @php $cfg = $fu->type_config; $badgeCls = $fu->badge_class; @endphp
                    <div class="px-5 py-3 flex items-start justify-between gap-3"
                         x-data="{ resolveOpen: false, rx: 0, ry: 0 }">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full border {{ $badgeCls }}">
                                    {{ $cfg['emoji'] }} {{ $cfg['label'] }}
                                </span>
                                <span class="text-[11px] text-gray-400">
                                    @php $d = $fu->created_at->diffInDays(now()); @endphp
                                    @if($d === 0) Aujourd'hui
                                    @elseif($d === 1) Hier
                                    @else Il y a {{ $d }}j
                                    @endif
                                    · par <span class="text-gray-600 font-medium">{{ $fu->creator->name }}</span>
                                </span>
                            </div>
                            @if($fu->note)
                                <p class="text-xs text-gray-500 mt-1">{{ $fu->note }}</p>
                            @endif
                        </div>
                        <div class="flex-shrink-0">
                            <button @click="const r=$el.getBoundingClientRect(); rx=r.right; ry=r.bottom+4; resolveOpen=!resolveOpen"
                                    type="button" class="btn-secondary btn-xs gap-1">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Résoudre
                            </button>
                            <template x-teleport="body">
                                <div x-show="resolveOpen" @click.outside="resolveOpen = false" x-transition
                                     :style="`position:fixed; right:${window.innerWidth - rx}px; top:${ry}px; z-index:9999;`"
                                     class="w-64 bg-white rounded-xl shadow-xl border border-gray-100 p-4 space-y-3">
                                    <p class="text-xs font-semibold text-gray-700">Marquer comme résolu</p>
                                    <form method="POST" action="{{ route('follow-ups.resolve', $fu) }}" class="space-y-2">
                                        @csrf @method('PATCH')
                                        <textarea name="resolution_note" rows="2"
                                                  placeholder="Note de résolution (optionnel)…"
                                                  class="form-input w-full text-xs resize-none"></textarea>
                                        <button type="submit"
                                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg px-3 py-1.5 transition-colors">
                                            ✓ Confirmer
                                        </button>
                                    </form>
                                </div>
                            </template>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Resolved history --}}
        @if($resolvedFus->count() > 0)
            <div class="border-t border-gray-100 px-5 py-3" x-data="{ show: false }">
                <button @click="show = !show" type="button"
                        class="flex items-center gap-1.5 text-xs text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="show ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    Historique résolu ({{ $resolvedFus->count() }})
                </button>
                <div x-show="show" x-transition class="mt-2 space-y-1.5">
                    @foreach($resolvedFus as $fu)
                        @php $cfg = $fu->type_config; $badgeCls = $fu->badge_class; @endphp
                        <div class="bg-gray-50 rounded-lg px-3 py-2 opacity-70 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded-full border {{ $badgeCls }}">
                                {{ $cfg['emoji'] }} {{ $cfg['label'] }}
                            </span>
                            @if($fu->resolution_note)
                                <span class="text-xs text-gray-500 italic">{{ $fu->resolution_note }}</span>
                            @endif
                            <span class="text-[11px] text-gray-400 ml-auto">
                                Résolu {{ $fu->resolved_at->diffForHumans() }}
                                @if($fu->resolver) par <span class="font-medium">{{ $fu->resolver->name }}</span> @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Recent attendance --}}
    @if($student->attendances->count() > 0)
    <div class="card">
        <div class="card-header"><h3 class="font-semibold text-sm">Présences récentes</h3></div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Groupe</th>
                        <th>Statut</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($student->attendances->take(10) as $att)
                        <tr>
                            <td class="text-xs">{{ $att->session->scheduled_at->format('d/m/Y') }}</td>
                            <td class="text-xs">{{ $att->session->group?->code ?? '—' }}</td>
                            <td>
                                @php $attc = ['present'=>'green','absent'=>'red','late'=>'yellow','excused'=>'blue'][$att->status] ?? 'gray'; @endphp
                                <span class="badge badge-{{ $attc }}">{{ ['present'=>'Présent','absent'=>'Absent','late'=>'En retard','excused'=>'Excusé'][$att->status] ?? ucfirst($att->status) }}</span>
                            </td>
                            <td class="text-xs text-gray-400">{{ $att->note ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>
</x-layouts.app>
