<x-layouts.app title="{{ $teacher->full_name }}">
<div class="space-y-5">

    @php
        $grads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
        $heroGrad = $grads[ord($teacher->full_name[0] ?? 'A') % count($grads)];
    @endphp

    {{-- Hero card --}}
    <div class="card overflow-hidden">
        <div class="h-1.5 w-full" style="background: {{ $heroGrad }};"></div>
        <div class="p-5 flex items-center gap-5 flex-wrap">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white text-2xl font-bold shadow-md flex-shrink-0"
                 style="background: {{ $heroGrad }};">
                {{ substr($teacher->full_name, 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl font-bold text-gray-900">{{ $teacher->full_name }}</h1>
                    @if($teacher->is_active)
                        <span class="badge-green">Actif</span>
                    @else
                        <span class="badge-gray">Inactif</span>
                    @endif
                </div>
                <div class="flex items-center gap-4 mt-1.5 text-xs text-gray-500 flex-wrap">
                    @if($teacher->specialty)
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            {{ $teacher->specialty }}
                        </span>
                    @endif
                    @if($teacher->phone)
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            {{ $teacher->phone }}
                        </span>
                    @endif
                    @if($teacher->email)
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            {{ $teacher->email }}
                        </span>
                    @endif
                    @if($teacher->salary_model)
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                            {{ $teacher->salary_model }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="flex gap-2 flex-shrink-0">
                <a href="{{ route('teachers.salary', $teacher) }}"
                   class="btn-ghost btn-sm text-xs text-emerald-600 hover:bg-emerald-50">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Salaire
                </a>
                <a href="{{ route('teachers.edit', $teacher) }}" class="btn-secondary btn-sm">Modifier</a>
                <a href="{{ route('teachers.index') }}" class="btn-secondary btn-sm">← Retour</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Info card --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-sm">Informations</h3>
            </div>
            <div class="card-body space-y-3 text-sm">
                @if($teacher->email)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Email</span>
                        <span class="font-medium text-gray-800">{{ $teacher->email }}</span>
                    </div>
                @endif
                @if($teacher->phone)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Téléphone</span>
                        <span class="font-medium text-gray-800">{{ $teacher->phone }}</span>
                    </div>
                @endif
                @if($teacher->specialty)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Spécialité</span>
                        <span class="font-medium text-gray-800">{{ $teacher->specialty }}</span>
                    </div>
                @endif
                @if($teacher->salary_model)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Modèle salaire</span>
                        <span class="badge-blue">
                            {{ $teacher->salary_model === 'percentage' ? 'Pourcentage du CA' : 'Salaire fixe mensuel' }}
                        </span>
                    </div>
                @endif
                @if($teacher->rib)
                    <div class="pt-2 border-t border-gray-100">
                        <p class="text-xs text-gray-500 mb-1">RIB bancaire</p>
                        <p class="font-mono text-xs text-gray-700 bg-gray-50 rounded-lg px-3 py-2">{{ $teacher->rib }}</p>
                    </div>
                @endif
                @if($teacher->notes)
                    <div class="pt-2 border-t border-gray-100">
                        <p class="text-xs text-gray-500 mb-1">Notes</p>
                        <p class="text-xs text-gray-700 leading-relaxed">{{ $teacher->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Salary due --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-emerald-500 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
                    </div>
                    <h3 class="font-semibold text-sm">Salaire du mois</h3>
                </div>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($salaryDue as $row)
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-gray-800">{{ $row['group']->code ?? '—' }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $row['detail'] }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Payé : <span class="text-emerald-600 font-medium">{{ number_format($row['paid'],0) }}</span>
                                / <span class="font-medium text-gray-600">{{ number_format($row['earned'],0) }} Dh</span>
                            </p>
                        </div>
                        @if($row['remaining'] > 0)
                            <span class="badge-yellow flex-shrink-0">{{ number_format($row['remaining'],0) }} Dh</span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs text-emerald-600 font-medium flex-shrink-0">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Payé
                            </span>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-gray-400 italic">Aucune compensation définie</div>
                @endforelse
            </div>
        </div>

        {{-- Active groups --}}
        <div class="card">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-indigo-500 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
                    </div>
                    <h3 class="font-semibold text-sm">Groupes actifs</h3>
                </div>
                <span class="text-xs text-gray-400 font-medium">{{ $groups->count() }}</span>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($groups as $group)
                    @php
                        $langGradients = ['DE'=>'linear-gradient(90deg,#1d4ed8,#3b82f6)','FR'=>'linear-gradient(90deg,#dc2626,#3b82f6)','EN'=>'linear-gradient(90deg,#1d4ed8,#dc2626)','AR'=>'linear-gradient(90deg,#15803d,#dc2626)','ES'=>'linear-gradient(90deg,#ca8a04,#dc2626)','IT'=>'linear-gradient(90deg,#15803d,#dc2626)'];
                        $gg = $langGradients[$group->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)';
                    @endphp
                    <div class="px-5 py-3 flex items-center gap-3">
                        <div class="w-7 h-7 rounded-lg flex-shrink-0 flex items-center justify-center text-white text-[10px] font-bold shadow-sm"
                             style="background: {{ $gg }};">
                            {{ substr($group->code, 0, 2) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('groups.show', $group) }}"
                               class="text-sm font-semibold text-gray-800 hover:text-blue-600 transition-colors block">
                                {{ $group->code }}
                            </a>
                            <p class="text-xs text-gray-400">{{ $group->language }} {{ $group->level }}</p>
                        </div>
                        <span class="text-xs text-gray-500 flex-shrink-0">{{ $group->activeStudents->count() }} étudiants</span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-gray-400 italic">Aucun groupe actif</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent payments --}}
    @if($teacher->payments->count() > 0)
    <div class="card">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-blue-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="font-semibold text-sm">Paiements reçus</h3>
            </div>
        </div>
        <div class="divide-y divide-gray-50">
            @foreach($teacher->payments as $payment)
                <div class="px-5 py-3 flex items-center gap-4 hover:bg-gray-50/60 transition-colors">
                    <div class="flex-shrink-0 w-20 text-xs text-gray-500 font-medium">
                        {{ $payment->paid_at?->format('d/m/Y') }}
                    </div>
                    <span class="text-xs font-semibold text-gray-700 bg-gray-100 px-2 py-0.5 rounded-md">{{ $payment->group?->code ?? '—' }}</span>
                    <span class="flex-1 text-sm font-bold text-gray-900">{{ number_format($payment->amount,0) }} Dh</span>
                    <span class="text-xs text-gray-400">{{ ucfirst($payment->method ?? '') }}</span>
                    @if($payment->notes)
                        <span class="text-xs text-gray-400 italic truncate max-w-32">{{ $payment->notes }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
</x-layouts.app>
