<x-layouts.app title="Présences — {{ $session->group?->code }}">
@php
    $group   = $session->group;
    $langGradients = ['DE'=>'linear-gradient(90deg,#1d4ed8,#3b82f6)','FR'=>'linear-gradient(90deg,#dc2626,#3b82f6)','EN'=>'linear-gradient(90deg,#1d4ed8,#dc2626)','AR'=>'linear-gradient(90deg,#15803d,#dc2626)','ES'=>'linear-gradient(90deg,#ca8a04,#dc2626)','IT'=>'linear-gradient(90deg,#15803d,#dc2626)'];
    $accentGrad = $group ? ($langGradients[$group->language ?? ''] ?? 'linear-gradient(90deg,#6366f1,#8b5cf6)') : 'linear-gradient(90deg,#6366f1,#8b5cf6)';

    $activeIds     = $activeStudents->pluck('id');
    $activeMap     = $attendanceMap->only($activeIds->toArray());
    $savedPresent  = $activeMap->where('status','present')->count();
    $savedAbsent   = $activeMap->where('status','absent')->count();
    $savedLate     = $activeMap->where('status','late')->count();
    $savedExcused  = $activeMap->where('status','excused')->count();
    $savedTotal    = $activeMap->count();
    $pct           = $savedTotal > 0 ? round($savedPresent / $savedTotal * 100) : 0;

    $absentStudents = $activeStudents->filter(
        fn($s) => ($attendanceMap[$s->id]?->status ?? null) === 'absent'
    );

    $statusCfg = [
        'present' => ['short'=>'P', 'label'=>'Présent', 'active'=>'border-emerald-500 bg-emerald-50 text-emerald-700'],
        'absent'  => ['short'=>'A', 'label'=>'Absent',  'active'=>'border-red-500 bg-red-50 text-red-700'],
        'late'    => ['short'=>'R', 'label'=>'Retard',  'active'=>'border-amber-500 bg-amber-50 text-amber-700'],
        'excused' => ['short'=>'E', 'label'=>'Excusé',  'active'=>'border-blue-500 bg-blue-50 text-blue-700'],
    ];
    $dotColors = ['present'=>'bg-emerald-400','absent'=>'bg-red-400','late'=>'bg-amber-400','excused'=>'bg-blue-400'];
    $avatarGrads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
@endphp

<div class="max-w-2xl mx-auto space-y-4 pb-24">

    {{-- Compact header --}}
    <div class="card overflow-hidden">
        <div class="h-1 w-full" style="background: {{ $accentGrad }};"></div>
        <div class="px-4 py-3 flex items-center gap-3">
            <a href="{{ route('attendance.index') }}"
               class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors flex-shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-bold text-gray-900">Présences</span>
                    @if($group)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold text-white shadow-sm"
                              style="background: {{ $accentGrad }};">{{ $group->code }}</span>
                    @endif
                    @if($group?->level)
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">{{ $group->level }}</span>
                    @endif
                </div>
                <div class="flex items-center gap-2 mt-0.5 text-xs text-gray-400 flex-wrap">
                    <span>{{ $session->scheduled_at->translatedFormat('l d/m/Y') }}</span>
                    <span>{{ $session->scheduled_at->format('H:i') }}</span>
                    @if($group?->teacher)
                        <span class="truncate">{{ $group->teacher->full_name }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Attendance summary (shown after first save) --}}
    @if($savedTotal > 0)
    <div class="card p-3">
        <div class="flex items-center gap-3 flex-wrap mb-2 text-xs font-bold">
            <span class="text-emerald-600">{{ $savedPresent }} présents</span>
            <span class="text-red-600">{{ $savedAbsent }} absents</span>
            @if($savedLate > 0)<span class="text-amber-600">{{ $savedLate }} retards</span>@endif
            @if($savedExcused > 0)<span class="text-blue-600">{{ $savedExcused }} excusés</span>@endif
            <span class="ml-auto {{ $pct >= 80 ? 'text-emerald-600' : ($pct >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $pct }}%</span>
        </div>
        <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-2 rounded-full {{ $pct >= 80 ? 'bg-emerald-400' : ($pct >= 50 ? 'bg-amber-400' : 'bg-red-400') }}"
                 style="width:{{ $pct }}%"></div>
        </div>
    </div>
    @endif

    {{-- Absent students WhatsApp list (shown after save) --}}
    @if($savedTotal > 0 && $absentStudents->count() > 0)
    <div class="card overflow-hidden border-red-100">
        <div class="px-4 py-2.5 border-b border-red-100 bg-red-50/60 flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span class="text-xs font-semibold text-red-700">Absents — Contacter via WhatsApp</span>
        </div>
        <div class="divide-y divide-gray-50">
            @foreach($absentStudents as $student)
                @php
                    $phone = $student->whatsapp ?: $student->phone;
                    $totalAbsent = $absentCounts[$student->id] ?? 0;
                    $ag = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                @endphp
                <div class="px-4 py-2.5 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                         style="background: {{ $ag }};">{{ substr($student->full_name, 0, 1) }}</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ $student->full_name }}</p>
                        @if($totalAbsent >= 3)
                            <p class="text-xs text-red-500 font-semibold">⚠ {{ $totalAbsent }} absences</p>
                        @else
                            <p class="text-xs text-gray-400">{{ $phone ?? '—' }}</p>
                        @endif
                    </div>
                    @if($phone)
                        @if($totalAbsent >= 3)
                            <a href="{{ \App\Helpers\WhatsApp::absenceAtRiskUrl($student, $totalAbsent) }}" target="_blank"
                               class="flex-shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-600 text-white hover:bg-red-700 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                ⚠ Alerte
                            </a>
                        @else
                            <a href="{{ \App\Helpers\WhatsApp::absenceNotificationUrl($student, $session) }}" target="_blank"
                               class="flex-shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#25D366] text-white hover:bg-[#1ebe5a] transition-colors">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                Absence
                            </a>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <form id="attendance-form" method="POST" action="{{ route('attendance.session.save', $session) }}">
        @csrf

        {{-- Teacher attendance --}}
        <div class="card mb-4">
            <div class="px-4 py-2.5 border-b border-gray-100 flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span class="text-sm font-semibold text-gray-700">Professeur</span>
                <span class="text-xs text-gray-400 truncate">{{ $group?->teacher?->full_name ?? '—' }}</span>
            </div>
            <div class="px-4 py-3">
                @php
                    $teacherAtt = $session->teacherAttendance;
                    $teacherStatusCfg = [
                        'present' => ['short'=>'P','label'=>'Présent','active'=>'border-emerald-500 bg-emerald-50 text-emerald-700'],
                        'absent'  => ['short'=>'A','label'=>'Absent', 'active'=>'border-red-500 bg-red-50 text-red-700'],
                        'late'    => ['short'=>'R','label'=>'Retard', 'active'=>'border-amber-500 bg-amber-50 text-amber-700'],
                    ];
                @endphp
                <div class="grid grid-cols-3 gap-2"
                     x-data="{ ts: '{{ $teacherAtt?->status ?? 'present' }}' }">
                    @foreach($teacherStatusCfg as $v => $cfg)
                        <label class="cursor-pointer" @click="ts = '{{ $v }}'">
                            <input type="radio" name="teacher_status" value="{{ $v }}"
                                   @checked(($teacherAtt?->status ?? 'present') === $v)
                                   class="sr-only">
                            <span class="block text-center py-2.5 rounded-xl border-2 text-sm font-semibold transition-all select-none cursor-pointer"
                                  :class="ts === '{{ $v }}' ? '{{ $cfg['active'] }}' : 'border-gray-200 text-gray-500 bg-white'">
                                <span class="sm:hidden">{{ $cfg['short'] }}</span>
                                <span class="hidden sm:inline">{{ $cfg['label'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Students list --}}
        <div class="card">
            <div class="px-4 py-3 border-b border-gray-100">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                        </svg>
                        <span class="text-sm font-semibold text-gray-700">Étudiants</span>
                        <span class="text-xs text-gray-400">({{ $activeStudents->count() }})</span>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" onclick="setAll('present')"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors">
                            ✓ Tous
                        </button>
                        <button type="button" onclick="setAll('absent')"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 transition-colors">
                            ✗ Absents
                        </button>
                    </div>
                </div>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" id="student-search"
                           oninput="filterStudents(this.value)"
                           placeholder="Rechercher un étudiant…"
                           class="form-input w-full pl-9 text-sm py-2">
                </div>
            </div>

            <div class="divide-y divide-gray-100">
                @forelse($activeStudents as $i => $student)
                    @php
                        $att = $attendanceMap[$student->id] ?? null;
                        $history = $recentHistory[$student->id] ?? collect();
                        $totalAbsent = $absentCounts[$student->id] ?? 0;
                        $phone = $student->whatsapp ?: $student->phone;
                        $ag = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                    @endphp
                    <div class="px-4 pt-3 pb-3" data-student-name="{{ strtolower($student->full_name) }}"
                         x-data="{ showNote: {{ $att?->note ? 'true' : 'false' }}, status: '{{ $att?->status ?? 'present' }}' }">
                        <input type="hidden" name="students[{{ $i }}][id]" value="{{ $student->id }}">

                        {{-- Name row --}}
                        <div class="flex items-center gap-2.5 mb-2.5">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm"
                                 style="background: {{ $ag }};">
                                {{ substr($student->full_name, 0, 1) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-800 truncate leading-tight">{{ $student->full_name }}</p>
                                <div class="flex items-center gap-0.5 mt-0.5">
                                    @forelse($history as $h)
                                        <span class="w-2 h-2 rounded-full {{ $dotColors[$h->status] ?? 'bg-gray-200' }}"
                                              title="{{ ucfirst($h->status) }}"></span>
                                    @empty
                                        <span class="text-[9px] text-gray-300 italic">—</span>
                                    @endforelse
                                    @if($totalAbsent >= 3)
                                        <span class="ml-1 text-[9px] font-bold text-red-500 bg-red-50 px-1 rounded">{{ $totalAbsent }}×</span>
                                    @endif
                                </div>
                            </div>
                            @if($phone)
                                <a href="{{ \App\Helpers\WhatsApp::contactUrl($phone) }}"
                                   target="_blank"
                                   title="WhatsApp"
                                   class="w-8 h-8 flex items-center justify-center rounded-lg bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366] hover:text-white transition-colors flex-shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </a>
                            @else
                                <div class="w-8 flex-shrink-0"></div>
                            @endif
                            <button type="button" @click="showNote = !showNote"
                                    title="Ajouter une note"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors flex-shrink-0"
                                    :class="showNote ? 'bg-indigo-100 text-indigo-600' : 'text-gray-300 hover:text-indigo-500 hover:bg-indigo-50'">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Full-width status control --}}
                        <div class="grid grid-cols-4 gap-1.5">
                            @foreach($statusCfg as $v => $cfg)
                                <label class="cursor-pointer" @click="status = '{{ $v }}'">
                                    <input type="radio" name="students[{{ $i }}][status]" value="{{ $v }}"
                                           @checked(($att?->status ?? 'present') === $v)
                                           class="sr-only">
                                    <span class="block text-center py-2.5 rounded-xl border-2 text-xs font-bold transition-all select-none cursor-pointer active:scale-95"
                                          :class="status === '{{ $v }}' ? '{{ $cfg['active'] }}' : 'border-gray-200 text-gray-500 bg-white'">
                                        <span class="sm:hidden">{{ $cfg['short'] }}</span>
                                        <span class="hidden sm:inline">{{ $cfg['label'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        {{-- Collapsible note --}}
                        <div x-show="showNote" x-transition class="mt-2">
                            <input type="text" name="students[{{ $i }}][note]" value="{{ $att?->note }}"
                                   class="form-input w-full text-sm" placeholder="Note…">
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center">
                        <p class="text-sm text-gray-400">Aucun étudiant actif dans ce groupe</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Inactive students accordion (paused / dropped) --}}
        @if($inactiveStudents->count() > 0)
        <div class="card mt-4 overflow-hidden border-amber-100"
             x-data="{ open: false }">

            {{-- Accordion header --}}
            <button type="button" @click="open = !open"
                    class="w-full flex items-center gap-3 px-4 py-3 text-left hover:bg-amber-50/60 transition-colors">
                <div class="w-7 h-7 rounded-lg bg-amber-100 flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-amber-800">Étudiants inactifs</p>
                    <p class="text-xs text-amber-600">
                        {{ $inactiveStudents->count() }} étudiant(s) en pause ou abandon
                        — absents par défaut, cochez si présents
                    </p>
                </div>
                <svg class="w-4 h-4 text-amber-500 flex-shrink-0 transition-transform duration-200"
                     :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            {{-- Accordion body --}}
            <div x-show="open" x-transition class="divide-y divide-amber-50 border-t border-amber-100">
                @foreach($inactiveStudents as $j => $student)
                    @php
                        $att  = $attendanceMap[$student->id] ?? null;
                        $history = $recentHistory[$student->id] ?? collect();
                        $phone   = $student->whatsapp ?: $student->phone;
                        $ag      = $avatarGrads[ord($student->full_name[0] ?? 'A') % count($avatarGrads)];
                        $statusBadge = match($student->status) {
                            'paused'  => ['label'=>'Pause',   'class'=>'bg-amber-100 text-amber-700'],
                            'dropped' => ['label'=>'Abandon', 'class'=>'bg-red-100 text-red-700'],
                            default   => ['label'=>$student->status, 'class'=>'bg-gray-100 text-gray-600'],
                        };
                    @endphp
                    <div class="px-4 pt-3 pb-3 bg-amber-50/30"
                         x-data="{ showNote: {{ $att?->note ? 'true' : 'false' }}, status: '{{ $att?->status ?? 'absent' }}' }">
                        <input type="hidden" name="inactive[{{ $j }}][id]" value="{{ $student->id }}">

                        {{-- Name row --}}
                        <div class="flex items-center gap-2.5 mb-2.5">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm opacity-75"
                                 style="background: {{ $ag }};">
                                {{ substr($student->full_name, 0, 1) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="text-sm font-medium text-gray-700 truncate leading-tight">{{ $student->full_name }}</p>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full {{ $statusBadge['class'] }}">
                                        {{ $statusBadge['label'] }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-0.5 mt-0.5">
                                    @forelse($history as $h)
                                        <span class="w-2 h-2 rounded-full {{ $dotColors[$h->status] ?? 'bg-gray-200' }}"
                                              title="{{ ucfirst($h->status) }}"></span>
                                    @empty
                                        <span class="text-[9px] text-gray-300 italic">—</span>
                                    @endforelse
                                </div>
                            </div>
                            @if($phone)
                                <a href="{{ \App\Helpers\WhatsApp::contactUrl($phone) }}"
                                   target="_blank"
                                   class="w-8 h-8 flex items-center justify-center rounded-lg bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366] hover:text-white transition-colors flex-shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                </a>
                            @else
                                <div class="w-8 flex-shrink-0"></div>
                            @endif
                            <button type="button" @click="showNote = !showNote"
                                    title="Ajouter une note"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors flex-shrink-0"
                                    :class="showNote ? 'bg-indigo-100 text-indigo-600' : 'text-gray-300 hover:text-indigo-500 hover:bg-indigo-50'">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Status grid (default: absent) --}}
                        <div class="grid grid-cols-4 gap-1.5">
                            @foreach($statusCfg as $v => $cfg)
                                <label class="cursor-pointer" @click="status = '{{ $v }}'">
                                    <input type="radio" name="inactive[{{ $j }}][status]" value="{{ $v }}"
                                           @checked(($att?->status ?? 'absent') === $v)
                                           class="sr-only">
                                    <span class="block text-center py-2.5 rounded-xl border-2 text-xs font-bold transition-all select-none cursor-pointer active:scale-95"
                                          :class="status === '{{ $v }}' ? '{{ $cfg['active'] }}' : 'border-gray-200 text-gray-400 bg-white'">
                                        <span class="sm:hidden">{{ $cfg['short'] }}</span>
                                        <span class="hidden sm:inline">{{ $cfg['label'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div x-show="showNote" x-transition class="mt-2">
                            <input type="text" name="inactive[{{ $j }}][note]" value="{{ $att?->note }}"
                                   class="form-input w-full text-sm" placeholder="Note…">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

    </form>

</div>

{{-- Sticky save bar --}}
<div class="fixed bottom-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-sm border-t border-gray-200 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] px-4 py-3 flex items-center gap-3">
    <button type="submit" form="attendance-form"
        class="flex-1 inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 active:bg-indigo-800 transition-colors shadow-sm">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
        </svg>
        Enregistrer les présences
    </button>
    <a href="{{ route('attendance.index') }}"
       class="px-5 py-3 rounded-xl bg-gray-100 text-gray-600 text-sm font-semibold hover:bg-gray-200 transition-colors">
        Annuler
    </a>
</div>

<script>
function setAll(status) {
    document.querySelectorAll('input[type="radio"][value="' + status + '"]').forEach(r => {
        if (r.name.startsWith('students[')) r.checked = true;
    });
}

function filterStudents(query) {
    const q = query.toLowerCase().trim();
    document.querySelectorAll('[data-student-name]').forEach(row => {
        row.style.display = (!q || row.dataset.studentName.includes(q)) ? '' : 'none';
    });
}
</script>
</x-layouts.app>
