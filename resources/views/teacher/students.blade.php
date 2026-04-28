<x-layouts.app title="Mes étudiants">
@php
    $dotColors = [
        'present' => 'bg-emerald-400',
        'absent'  => 'bg-red-400',
        'late'    => 'bg-amber-400',
        'excused' => 'bg-blue-400',
    ];

    $totalStudents   = $groups->sum(fn($g) => $g->activeStudents->count());
    $atRiskCount     = 0;
    foreach ($groups as $g) {
        foreach ($g->activeStudents as $s) {
            if (($stats[$s->id]?->absent_count ?? 0) >= 3) $atRiskCount++;
        }
    }
    $avgRate = 0;
    $rateCount = 0;
    foreach ($stats as $row) {
        if ($row->total > 0) {
            $avgRate += round($row->present_count / $row->total * 100);
            $rateCount++;
        }
    }
    $avgRate = $rateCount > 0 ? round($avgRate / $rateCount) : null;
@endphp

<div class="space-y-6">

    {{-- Page header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Mes étudiants</h1>
            <p class="page-subtitle">{{ $teacher->full_name }}</p>
        </div>
        <a href="{{ route('attendance.index') }}" class="btn-primary btn-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            Saisir présences
        </a>
    </div>

    {{-- Stats row --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-blue-50 border border-blue-100/60 rounded-xl px-4 py-3 shadow-sm text-center">
            <p class="text-2xl font-bold text-blue-700">{{ $totalStudents }}</p>
            <p class="text-xs text-blue-400 mt-0.5">Étudiants actifs</p>
        </div>
        <div class="{{ $avgRate !== null ? 'bg-emerald-50 border-emerald-100/60' : 'bg-gray-50 border-gray-100/60' }} border rounded-xl px-4 py-3 shadow-sm text-center">
            <p class="text-2xl font-bold {{ $avgRate !== null ? ($avgRate >= 80 ? 'text-emerald-600' : ($avgRate >= 60 ? 'text-amber-500' : 'text-red-500')) : 'text-gray-300' }}">
                {{ $avgRate !== null ? $avgRate.'%' : '—' }}
            </p>
            <p class="text-xs {{ $avgRate !== null ? 'text-emerald-400' : 'text-gray-400' }} mt-0.5">Assiduité moyenne</p>
        </div>
        <div class="{{ $atRiskCount > 0 ? 'bg-red-50 border-red-100/60' : 'bg-gray-50 border-gray-100/60' }} border rounded-xl px-4 py-3 shadow-sm text-center">
            <p class="text-2xl font-bold {{ $atRiskCount > 0 ? 'text-red-500' : 'text-gray-300' }}">{{ $atRiskCount }}</p>
            <p class="text-xs {{ $atRiskCount > 0 ? 'text-red-400' : 'text-gray-400' }} mt-0.5">À risque (3+ abs.)</p>
        </div>
    </div>

    {{-- Groups --}}
    @forelse($groups as $group)
        @php
            $langGradients = ['DE'=>'linear-gradient(90deg,#1d4ed8,#3b82f6)','FR'=>'linear-gradient(90deg,#dc2626,#3b82f6)','EN'=>'linear-gradient(90deg,#1d4ed8,#dc2626)','AR'=>'linear-gradient(90deg,#15803d,#dc2626)','ES'=>'linear-gradient(90deg,#ca8a04,#dc2626)','IT'=>'linear-gradient(90deg,#15803d,#dc2626)'];
            $grad = $langGradients[$group->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)';
            $levelColors = ['A1'=>'emerald','A2'=>'teal','B1'=>'blue','B2'=>'indigo','C1'=>'purple','C2'=>'rose'];
            $levelColor = $levelColors[$group->level ?? ''] ?? 'gray';
        @endphp
        <div class="card overflow-hidden">
            {{-- Group header --}}
            <div class="h-0.5 w-full" style="background: {{ $grad }};"></div>
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold text-white shadow-sm"
                          style="background: {{ $grad }};">
                        {{ $group->code }}
                    </span>
                    @if($group->level)
                        <span class="badge badge-{{ $levelColor }}">{{ $group->level }}</span>
                    @endif
                    <span class="text-xs text-gray-400">{{ $group->activeStudents->count() }} étudiant(s)</span>
                    @if($group->schedule_label && $group->schedule_label !== '—')
                        <span class="text-xs text-gray-400 hidden sm:inline">· {{ $group->schedule_label }}</span>
                    @endif
                </div>
                <a href="{{ route('attendance.index') }}?group_id={{ $group->id }}"
                   class="btn-secondary btn-xs">
                    Présences →
                </a>
            </div>

            {{-- Students table --}}
            @if($group->activeStudents->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-gray-400 italic">Aucun étudiant actif</div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($group->activeStudents->sortBy('full_name') as $student)
                        @php
                            $s         = $stats[$student->id] ?? null;
                            $total     = $s?->total ?? 0;
                            $present   = $s?->present_count ?? 0;
                            $absent    = $s?->absent_count ?? 0;
                            $late      = $s?->late_count ?? 0;
                            $rate      = $total > 0 ? round($present / $total * 100) : null;
                            $atRisk    = $absent >= 3;
                            $history   = $recentAtt[$student->id] ?? collect();
                            $phone     = $student->whatsapp ?: $student->phone;

                            $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
                            $avatarGrad = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                        @endphp
                        <div class="px-4 py-3 flex items-center gap-3 {{ $atRisk ? 'bg-red-50/40' : 'hover:bg-gray-50/60' }} transition-colors">

                            {{-- Avatar --}}
                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm"
                                 style="background: {{ $avatarGrad }};">
                                {{ substr($student->full_name, 0, 1) }}
                            </div>

                            {{-- Name + phone --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="text-sm font-semibold text-gray-800 truncate">{{ $student->full_name }}</p>
                                    @if($atRisk)
                                        <span class="text-xs font-bold text-red-600 bg-red-100 px-1.5 py-0.5 rounded-full">⚠ {{ $absent }} abs.</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-400 truncate">{{ $phone ?? 'Pas de numéro' }}</p>
                            </div>

                            {{-- Attendance rate --}}
                            <div class="w-24 flex-shrink-0 hidden sm:block">
                                @if($rate !== null)
                                    <div class="flex items-center gap-1.5">
                                        <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                            <div class="h-1.5 rounded-full {{ $rate >= 80 ? 'bg-emerald-400' : ($rate >= 60 ? 'bg-amber-400' : 'bg-red-400') }}"
                                                 style="width:{{ $rate }}%;"></div>
                                        </div>
                                        <span class="text-xs font-bold {{ $rate >= 80 ? 'text-emerald-600' : ($rate >= 60 ? 'text-amber-500' : 'text-red-500') }}">{{ $rate }}%</span>
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $present }}/{{ $total }} séances</p>
                                @else
                                    <span class="text-xs text-gray-300 italic">Aucune donnée</span>
                                @endif
                            </div>

                            {{-- History dots --}}
                            <div class="flex items-center gap-1 flex-shrink-0 hidden md:flex">
                                @forelse($history as $h)
                                    <span class="w-2.5 h-2.5 rounded-full {{ $dotColors[$h->status] ?? 'bg-gray-200' }}"
                                          title="{{ ucfirst($h->status) }}"></span>
                                @empty
                                    <span class="text-[9px] text-gray-300 italic">—</span>
                                @endforelse
                            </div>

                            {{-- WhatsApp actions --}}
                            @if($phone)
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    @if($atRisk)
                                        <a href="{{ \App\Helpers\WhatsApp::absenceAtRiskUrl($student, $absent) }}"
                                           target="_blank"
                                           title="Message 'à risque' pour {{ $student->full_name }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-red-600 text-white hover:bg-red-700 transition-colors shadow-sm">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                            Alerter
                                        </a>
                                    @else
                                        <a href="{{ \App\Helpers\WhatsApp::contactUrl($phone) }}"
                                           target="_blank"
                                           title="Contacter {{ $student->full_name }}"
                                           class="w-8 h-8 flex items-center justify-center rounded-lg bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366] hover:text-white transition-colors">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="card py-16 text-center">
            <p class="text-4xl mb-3">📚</p>
            <p class="font-semibold text-gray-700">Aucun groupe actif assigné</p>
            <p class="text-sm text-gray-400 mt-1">Contactez l'administrateur pour être assigné à un groupe.</p>
        </div>
    @endforelse
</div>
</x-layouts.app>
