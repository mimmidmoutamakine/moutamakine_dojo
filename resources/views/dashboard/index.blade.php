<x-layouts.app title="Dashboard">

<div class="space-y-6">

    {{-- ── Page header ── --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Tableau de bord</h1>
            <p class="page-subtitle">{{ now()->isoFormat('dddd D MMMM YYYY') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('leads.create') }}" class="btn-primary btn-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Ajouter lead
            </a>
            <a href="{{ route('groups.create') }}" class="btn-secondary btn-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Créer groupe
            </a>
            <a href="{{ route('schedule.index') }}" class="btn-secondary btn-sm">Planning</a>
            <form method="POST" action="{{ route('admin.fixPaymentAmounts') }}">
                @csrf
                <button type="submit" class="btn-secondary btn-sm" title="Recalibrer les montants des paiements selon les prix actuels des groupes">
                    Recalibrer prix
                </button>
            </form>
        </div>
    </div>

    {{-- ── Main stat cards ── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 stagger">
        <a href="{{ route('students.index') }}" class="stat-card group">
            <div class="stat-icon stat-gradient-blue shadow-md">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900">{{ $stats['total_students'] }}</p>
                <p class="text-xs text-gray-500 mt-0.5">Étudiants actifs</p>
                <p class="text-[10px] text-blue-500 mt-1 font-medium opacity-0 group-hover:opacity-100 transition-opacity">Voir la liste →</p>
            </div>
        </a>

        <a href="{{ route('groups.index') }}" class="stat-card group">
            <div class="stat-icon stat-gradient-purple shadow-md">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900">{{ $stats['active_groups'] }}</p>
                <p class="text-xs text-gray-500 mt-0.5">Groupes actifs</p>
                <p class="text-[10px] text-purple-500 mt-1 font-medium opacity-0 group-hover:opacity-100 transition-opacity">Voir les groupes →</p>
            </div>
        </a>

        <a href="{{ route('payments.index') }}" class="stat-card group">
            <div class="stat-icon stat-gradient-green shadow-md">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-emerald-700">{{ number_format($collectedMonth, 0, ',', ' ') }} <span class="text-sm font-normal text-gray-400">Dh</span></p>
                <p class="text-xs text-gray-500 mt-0.5">Encaissé ce mois</p>
                <p class="text-[10px] text-emerald-500 mt-1 font-medium opacity-0 group-hover:opacity-100 transition-opacity">Voir paiements →</p>
            </div>
        </a>

        <a href="{{ route('payments.index', ['status'=>'overdue']) }}" class="stat-card group">
            <div class="stat-icon shadow-md {{ $paymentStats['overdue'] > 0 ? 'stat-gradient-red' : 'bg-gray-200' }}">
                <svg class="w-5 h-5 {{ $paymentStats['overdue'] > 0 ? 'text-white' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold {{ $paymentStats['overdue'] > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $paymentStats['overdue'] }}</p>
                <p class="text-xs text-gray-500 mt-0.5">Paiements en retard</p>
                @if($paymentStats['overdue'] > 0)
                    <p class="text-[10px] text-red-500 mt-1 font-medium opacity-0 group-hover:opacity-100 transition-opacity">Voir les retards →</p>
                @endif
            </div>
        </a>
    </div>


    {{-- ── Revenue bar + Payment mini-stats ── --}}
    <div class="card">
        <div class="card-header">
            <h2 class="font-semibold text-gray-800 text-sm">Recouvrement — {{ now()->isoFormat('MMMM YYYY') }}</h2>
            <a href="{{ route('payments.index') }}" class="text-xs text-blue-600 hover:underline">Voir tout →</a>
        </div>
        <div class="px-5 py-4 space-y-4">
            <div>
                <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                    <span>Encaissé : <strong class="text-gray-800">{{ number_format($collectedMonth,0,',',' ') }} Dh</strong></span>
                    <span>Attendu : <strong class="text-gray-800">{{ number_format($expectedMonth,0,',',' ') }} Dh</strong></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
                    <div class="h-2.5 rounded-full transition-all duration-700 ease-out"
                         style="width: {{ $collectionRate }}%; background: {{ $collectionRate >= 80 ? 'linear-gradient(90deg,#10b981,#059669)' : ($collectionRate >= 50 ? 'linear-gradient(90deg,#f59e0b,#d97706)' : 'linear-gradient(90deg,#ef4444,#dc2626)') }}"></div>
                </div>
                <p class="text-xs text-gray-400 mt-1"><span class="font-semibold text-gray-700">{{ $collectionRate }}%</span> collecté</p>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <a href="{{ route('payments.index') }}"
                   class="text-center p-3 rounded-lg bg-amber-50 hover:bg-amber-100 transition-colors">
                    <p class="text-xl font-bold text-amber-700">{{ $paymentStats['due_today'] }}</p>
                    <p class="text-[10px] text-gray-500 mt-0.5">Dûs aujourd'hui</p>
                </a>
                <a href="{{ route('payments.index') }}"
                   class="text-center p-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 transition-colors">
                    <p class="text-xl font-bold text-indigo-700">{{ $paymentStats['due_soon'] }}</p>
                    <p class="text-[10px] text-gray-500 mt-0.5">Dans 5 jours</p>
                </a>
                <a href="{{ route('payments.index', ['status'=>'partial']) }}"
                   class="text-center p-3 rounded-lg bg-orange-50 hover:bg-orange-100 transition-colors">
                    <p class="text-xl font-bold text-orange-600">{{ $paymentStats['partial'] }}</p>
                    <p class="text-[10px] text-gray-500 mt-0.5">Partiels</p>
                </a>
            </div>
        </div>
    </div>

    {{-- ── Today's schedule + Overdue ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Today's sessions --}}
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-gray-800 text-sm">
                    Séances aujourd'hui
                    @php $total = $todaySessions->count() + $todayIntroSessions->count(); @endphp
                    @if($total > 0)<span class="badge-blue ml-2">{{ $total }}</span>@endif
                </h2>
                <a href="{{ route('schedule.index') }}" class="text-xs text-blue-600 hover:underline">Planning →</a>
            </div>
            @if($todaySessions->isEmpty() && $todayIntroSessions->isEmpty())
                <div class="px-5 py-10 text-center text-gray-400 text-sm">Aucune séance prévue aujourd'hui.</div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($todayIntroSessions as $s)
                        <div class="flex items-center gap-3 px-4 py-3">
                            <span class="text-xs font-bold text-gray-500 w-10 shrink-0">{{ $s->scheduled_at->format('H:i') }}</span>
                            <span class="badge-purple shrink-0">Intro</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-800">{{ $s->group->code ?? '?' }}</p>
                                @if($s->group?->teacher)<p class="text-xs text-gray-400">{{ $s->group->teacher->full_name }}</p>@endif
                            </div>
                            <a href="{{ route('attendance.session', $s->id) }}" class="btn-ghost btn-xs">Présences</a>
                        </div>
                    @endforeach
                    @foreach($todaySessions as $s)
                        <div class="flex items-center gap-3 px-4 py-3">
                            <span class="text-xs font-bold text-gray-500 w-10 shrink-0">{{ $s->scheduled_at->format('H:i') }}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-800">{{ $s->group->code ?? '?' }}</p>
                                @if($s->group?->teacher)<p class="text-xs text-gray-400">{{ $s->group->teacher->full_name }}</p>@endif
                            </div>
                            <span class="badge {{ $s->status === 'conducted' ? 'badge-green' : ($s->status === 'skipped' ? 'badge-red' : 'badge-gray') }} text-[10px] shrink-0">
                                {{ $s->status === 'conducted' ? 'Effectuée' : ($s->status === 'skipped' ? 'Sautée' : 'Prévue') }}
                            </span>
                            <a href="{{ route('attendance.session', $s->id) }}" class="btn-ghost btn-xs shrink-0">Présences</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Overdue payments --}}
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-gray-800 text-sm">
                    Paiements en retard
                    @if($paymentStats['overdue'] > 0)<span class="badge-red ml-2">{{ $paymentStats['overdue'] }}</span>@endif
                </h2>
                <a href="{{ route('payments.index', ['status'=>'overdue']) }}" class="text-xs text-blue-600 hover:underline">Voir tout →</a>
            </div>
            @if($overduePayments->isEmpty())
                <div class="px-5 py-10 text-center text-gray-400 text-sm">
                    <svg class="w-10 h-10 mx-auto mb-2 text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Aucun paiement en retard 🎉
                </div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($overduePayments as $p)
                        <div class="flex items-center gap-3 px-4 py-2.5">
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('students.show', $p->student_id) }}" class="text-sm font-medium text-gray-800 hover:text-blue-600 truncate block">
                                    {{ $p->student->full_name }}
                                </a>
                                <p class="text-[10px] text-gray-400">{{ $p->student->group?->code ?? '—' }} · {{ $p->days_overdue }}j retard</p>
                            </div>
                            <span class="text-sm font-semibold text-red-600 shrink-0">{{ number_format($p->amount_remaining, 0) }} Dh</span>
                            @if($p->student->phone)
                                @php $wa = \App\Helpers\WhatsApp::paymentReminderUrl($p->student, $p); @endphp
                                <a href="{{ $wa['url'] }}" target="_blank" class="{{ $wa['css'] }} btn-xs shrink-0">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ── Hot leads + Teachers ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Hot leads --}}
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-gray-800 text-sm">Leads à suivre</h2>
                <a href="{{ route('leads.index') }}" class="text-xs text-blue-600 hover:underline">Voir tout →</a>
            </div>
            @if($hotLeads->isEmpty())
                <div class="px-5 py-8 text-center text-gray-400 text-sm">Aucun lead en cours.</div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($hotLeads as $lead)
                        <div class="flex items-center gap-3 px-4 py-2.5">
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('leads.show', $lead) }}" class="text-sm font-medium text-gray-800 hover:text-blue-600 truncate block">{{ $lead->full_name }}</a>
                                <p class="text-xs text-gray-400">{{ $lead->language_interest }}{{ $lead->desired_level ? ' · '.$lead->desired_level : '' }}</p>
                            </div>
                            @php $color = \App\Models\Lead::leadStatusColor($lead->status); @endphp
                            <span class="badge badge-{{ $color }} text-[10px] shrink-0">
                                {{ \App\Models\Lead::leadStatuses()[$lead->status] ?? $lead->status }}
                            </span>
                            @if($lead->phone)
                                <a href="{{ \App\Helpers\WhatsApp::leadFollowupUrl($lead, '') }}" target="_blank" class="btn-whatsapp btn-xs shrink-0">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Teacher salary alerts --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <div class="w-5 h-5 rounded-md bg-amber-500 flex items-center justify-center flex-shrink-0">
                        <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                    </div>
                    <h2 class="font-semibold text-gray-800 text-sm">Salaires à payer — {{ now()->translatedFormat('F Y') }}</h2>
                </div>
                <a href="{{ route('teachers.index') }}" class="text-xs text-blue-600 hover:underline">Tous les profs →</a>
            </div>
            @if($teachersToPay->isEmpty())
                <div class="px-5 py-8 text-center">
                    <svg class="w-8 h-8 text-emerald-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-sm text-gray-400">Tous les salaires du mois sont réglés.</p>
                </div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($teachersToPay as $item)
                        @php $t = $item['teacher']; @endphp
                        <div class="px-4 py-3 flex items-center gap-3">
                            {{-- Avatar --}}
                            @php
                                $grads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
                                $g = $grads[ord($t->full_name[0] ?? 'A') % count($grads)];
                            @endphp
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                                 style="background:{{ $g }}">{{ substr($t->full_name,0,1) }}</div>

                            {{-- Name + breakdown --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-800">{{ $t->full_name }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    @foreach($item['rows'] as $row)
                                        <span class="mr-2">{{ $row['group']->code ?? '—' }}:
                                            <span class="text-gray-600 font-medium">{{ number_format($row['remaining'],0) }} Dh</span>
                                        </span>
                                    @endforeach
                                </p>
                            </div>

                            {{-- Total + pay button --}}
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-sm font-bold text-amber-600">{{ number_format($item['total_remaining'],0) }} Dh</span>
                                <a href="{{ route('teachers.salary', $t) }}"
                                   class="btn-primary btn-xs">Payer</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>

</x-layouts.app>
