<x-layouts.app title="Étudiants">

<div class="space-y-5" x-data="{
    payModal: false, selectedStudent: null,
    statusModal: false,
    init() {}
}">

    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Étudiants</h1>
            <p class="page-subtitle">{{ $stats['active'] }} actifs · {{ $stats['total'] }} total</p>
        </div>
        <a href="{{ route('students.create') }}" class="btn-primary btn-sm">+ Inscrire étudiant</a>
    </div>

    {{-- Stats strip --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="stats-strip-item bg-emerald-50 border border-emerald-100/50">
            <div class="stats-strip-value text-emerald-600">{{ $stats['active'] }}</div>
            <div class="stats-strip-label">Actifs</div>
        </div>
        <div class="stats-strip-item bg-amber-50 border border-amber-100/50">
            <div class="stats-strip-value text-amber-500">{{ $stats['paused'] }}</div>
            <div class="stats-strip-label">En pause</div>
        </div>
        <div class="stats-strip-item bg-gray-50 border border-gray-100/50">
            <div class="stats-strip-value text-gray-700">{{ $stats['total'] }}</div>
            <div class="stats-strip-label">Total</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <div class="flex-1 min-w-48">
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-input" placeholder="Nom ou téléphone…">
        </div>
        <select name="group_id" class="form-select w-44">
            <option value="">Tous les groupes</option>
            @foreach($groups as $g)
                <option value="{{ $g->id }}" @selected(request('group_id') == $g->id)>{{ $g->code }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select w-40">
            <option value="">Tous statuts</option>
            @foreach(['active'=>'Actif','paused'=>'En pause','completed'=>'Terminé','dropped'=>'Abandonné'] as $v => $l)
                <option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('students.index') }}" class="btn-secondary btn-sm">Reset</a>
    </form>

    {{-- Table --}}
    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Groupe</th>
                        <th>Statut</th>
                        <th>Paiement</th>
                        <th>Badges</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        @php
                            $nextPay = $student->nextPayment;
                            $statusColor = \App\Models\Student::statusColor($student->status);
                            $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#ef4444,#dc2626)','linear-gradient(135deg,#6366f1,#4f46e5)'];
                            $avatarGrad  = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                        @endphp
                        <tr class="group/row">
                            {{-- Name --}}
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm"
                                         style="background: {{ $avatarGrad }};">
                                        {{ substr($student->full_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('students.show', $student) }}" class="font-medium text-gray-900 hover:text-blue-600 text-sm">
                                            {{ $student->full_name }}
                                        </a>
                                        <p class="text-xs text-gray-400">{{ $student->phone }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Group (inline transfer) --}}
                            <td x-data="{ open: false }">
                                <div class="relative">
                                    <button @click="open=!open" type="button"
                                            class="text-left hover:opacity-80 transition-opacity">
                                        @if($student->group)
                                            <span class="text-xs font-semibold text-blue-600 flex items-center gap-0.5">
                                                {{ $student->group->code }}
                                                <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                                            </span>
                                            <p class="text-xs text-gray-400">{{ $student->group->teacher?->full_name }}</p>
                                        @else
                                            <span class="text-xs text-gray-400 flex items-center gap-0.5">
                                                — <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                                            </span>
                                        @endif
                                    </button>
                                    <div x-show="open" @click.outside="open=false" x-transition
                                         class="absolute top-full mt-1 left-0 bg-white border border-gray-200 rounded-xl shadow-xl z-30 py-1 w-52">
                                        <p class="px-3 pt-1 pb-2 text-[10px] font-semibold text-gray-400 uppercase tracking-wide border-b border-gray-100">Changer de groupe</p>
                                        @foreach($groups as $g)
                                            @if($g->id !== $student->group_id)
                                                <form method="POST" action="{{ route('students.transfer', $student) }}">
                                                    @csrf
                                                    <input type="hidden" name="group_id" value="{{ $g->id }}">
                                                    <button type="submit"
                                                            class="w-full text-left px-3 py-2 text-xs hover:bg-blue-50 text-gray-700 flex items-center justify-between gap-2">
                                                        <span class="font-medium">{{ $g->code }}</span>
                                                        <span class="text-gray-400">{{ $g->level }}</span>
                                                    </button>
                                                </form>
                                            @else
                                                <div class="px-3 py-2 text-xs text-blue-600 font-semibold flex items-center justify-between bg-blue-50/50">
                                                    <span>{{ $g->code }}</span>
                                                    <span class="text-[10px] text-blue-400">actuel</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </td>

                            {{-- Status inline edit --}}
                            <td x-data="{ open: false }">
                                <div class="relative">
                                    <button @click="open=!open" class="badge badge-{{ $statusColor }} cursor-pointer hover:opacity-80">
                                        {{ ['active'=>'Actif','paused'=>'En pause','completed'=>'Terminé','dropped'=>'Abandonné'][$student->status] ?? ucfirst($student->status) }}
                                        <svg class="w-3 h-3 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="open" @click.outside="open=false"
                                         class="absolute top-full mt-1 left-0 bg-white border border-gray-200 rounded-xl shadow-xl z-20 py-1 w-40">
                                        @foreach(['active'=>'Actif','paused'=>'En pause','completed'=>'Terminé','dropped'=>'Abandonné'] as $v => $l)
                                            <form method="POST" action="{{ route('students.status', $student) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $v }}">
                                                <button type="submit"
                                                    class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50 {{ $student->status === $v ? 'font-semibold text-blue-600' : 'text-gray-700' }}">
                                                    {{ $l }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            </td>

                            {{-- Payment --}}
                            <td>
                                @if($nextPay)
                                    @php $payColor = \App\Models\Payment::statusColor($nextPay->status); @endphp
                                    <div>
                                        <span class="badge badge-{{ $payColor }}">{{ ucfirst($nextPay->status) }}</span>
                                        <p class="text-xs text-gray-400 mt-0.5">
                                            @if($nextPay->is_overdue)
                                                <span class="text-red-500">{{ $nextPay->days_overdue }}j retard</span>
                                            @else
                                                {{ $nextPay->due_date->format('d/m/Y') }}
                                            @endif
                                            · {{ number_format($nextPay->amount_remaining, 0) }} Dh
                                        </p>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>

                            {{-- Badges --}}
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @if($student->pending_requests > 0)
                                        <span class="badge-orange" title="Articles demandés">
                                            🛒 {{ $student->pending_requests }}
                                        </span>
                                    @endif
                                    @if($student->unpaid_purchases > 0)
                                        <span class="badge-red" title="Achats impayés">
                                            ⚠ Achats
                                        </span>
                                    @endif
                                    @if($student->open_follow_ups > 0)
                                        <a href="{{ route('follow-ups.index') }}"
                                           class="inline-flex items-center gap-0.5 text-[10px] font-semibold bg-rose-100 text-rose-700 border border-rose-200 rounded-full px-1.5 py-0.5 hover:bg-rose-200 transition-colors"
                                           title="Situation à suivre">
                                            🚩 {{ $student->open_follow_ups }}
                                        </a>
                                    @endif
                                </div>
                            </td>

                            {{-- Quick actions --}}
                            <td>
                                <div class="flex items-center gap-1">
                                    {{-- Signaler situation --}}
                                    <div x-data="{ flagOpen: false }" class="relative">
                                        <button @click="flagOpen = !flagOpen" type="button"
                                                title="Signaler une situation"
                                                class="btn-ghost btn-xs {{ $student->open_follow_ups > 0 ? 'text-rose-500' : 'text-gray-400' }}">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/>
                                            </svg>
                                        </button>
                                        <div x-show="flagOpen" @click.outside="flagOpen = false" x-transition
                                             class="absolute right-0 bottom-full mb-1 w-72 bg-white rounded-xl shadow-xl border border-gray-100 p-4 z-50 space-y-3">
                                            <p class="text-xs font-semibold text-gray-800">Signaler une situation</p>
                                            <form method="POST" action="{{ route('follow-ups.store', $student) }}" class="space-y-2">
                                                @csrf
                                                <select name="type" class="form-select w-full text-xs" required>
                                                    <option value="">Type de situation…</option>
                                                    @foreach(\App\Models\StudentFollowUp::TYPES as $k => $t)
                                                        <option value="{{ $k }}">{{ $t['emoji'] }} {{ $t['label'] }}</option>
                                                    @endforeach
                                                </select>
                                                <textarea name="note" rows="2"
                                                          placeholder="Note (optionnel)…"
                                                          class="form-input w-full text-xs resize-none"></textarea>
                                                <button type="submit" class="btn-primary btn-sm w-full justify-center text-xs">
                                                    Signaler
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <a href="{{ route('students.show', $student) }}" class="btn-ghost btn-xs" title="Profil">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </a>
                                    @if($student->whatsapp_number)
                                        @if($nextPay && $nextPay->whatsapp_urgency !== 'none')
                                            @php $wa = \App\Helpers\WhatsApp::paymentReminderUrl($student, $nextPay); @endphp
                                            <a href="{{ $wa['url'] }}" target="_blank" class="{{ $wa['css'] }} btn-xs" title="WhatsApp rappel paiement">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                            </a>
                                        @endif
                                    @endif
                                    <a href="{{ route('purchases.create', ['student_id' => $student->id]) }}" class="btn-ghost btn-xs" title="Achat">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                    </div>
                                    <p class="text-sm font-medium text-gray-500">Aucun étudiant</p>
                                    <a href="{{ route('students.create') }}" class="btn-primary btn-sm mt-4">+ Inscrire</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $students->links() }}</div>
        @endif
    </div>

</div>

</x-layouts.app>
