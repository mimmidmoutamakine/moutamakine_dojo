<x-layouts.app title="Import en masse">
<div class="max-w-3xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Import en masse</h1>
            <p class="text-sm text-gray-500 mt-0.5">Importer professeurs, groupes, étudiants et paiements depuis un fichier JSON</p>
        </div>
    </div>

    {{-- Validation errors --}}
    @if($errors->any())
        <div class="alert-danger rounded-xl p-4">
            <ul class="space-y-1 text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Upload form --}}
    @if(!isset($results))
    <div class="card">
        <div class="card-body space-y-5">
            <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data"
                  x-data="{ file: null, dragging: false }" class="space-y-5">
                @csrf

                {{-- Drop zone --}}
                <div
                    @dragover.prevent="dragging=true"
                    @dragleave.prevent="dragging=false"
                    @drop.prevent="dragging=false; file=$event.dataTransfer.files[0]; $refs.fileInput.files=$event.dataTransfer.files"
                    :class="dragging ? 'border-blue-400 bg-blue-50' : 'border-gray-200 bg-gray-50 hover:border-blue-300 hover:bg-blue-50/50'"
                    class="relative border-2 border-dashed rounded-xl p-8 text-center transition-all duration-150 cursor-pointer"
                    @click="$refs.fileInput.click()">

                    <input type="file" name="file" accept=".json,application/json"
                           x-ref="fileInput" class="hidden"
                           @change="file=$event.target.files[0]" required>

                    <div x-show="!file" class="space-y-2">
                        <svg class="w-10 h-10 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                        <p class="text-sm font-medium text-gray-600">Glisser le fichier ici ou <span class="text-blue-600">parcourir</span></p>
                        <p class="text-xs text-gray-400">Fichier JSON uniquement · max 20 Mo</p>
                    </div>

                    <div x-show="file" class="space-y-1">
                        <svg class="w-8 h-8 mx-auto text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-sm font-semibold text-gray-700" x-text="file?.name"></p>
                        <p class="text-xs text-gray-400" x-text="file ? (file.size/1024).toFixed(1)+' Ko' : ''"></p>
                    </div>
                </div>

                {{-- Options --}}
                <div class="flex items-start gap-3 p-4 rounded-xl bg-amber-50 border border-amber-100">
                    <input type="checkbox" name="dry_run" id="dry_run" value="1"
                           class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <label for="dry_run" class="text-sm cursor-pointer">
                        <span class="font-medium text-amber-800">Mode simulation</span>
                        <span class="text-amber-700"> — Prévisualiser les changements sans écrire en base de données</span>
                    </label>
                </div>

                {{-- JSON format reference --}}
                <details class="group">
                    <summary class="cursor-pointer text-sm font-medium text-gray-500 hover:text-gray-700 flex items-center gap-1.5 select-none">
                        <svg class="w-4 h-4 transition-transform group-open:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                        Format attendu du fichier JSON
                    </summary>
                    <div class="mt-3 rounded-xl bg-slate-900 text-slate-200 p-4 text-xs font-mono overflow-x-auto leading-5">
<pre>{
  "teachers": [
    { "full_name": "...", "specialty": "...", "salary_model": "fixed_per_group",
      "payment_method": "cash", "is_active": true }
  ],
  "groups": [
    { "code": "DE125", "language": "DE", "level": "A1", "type": "language",
      "course_name": "Allemand", "teacher": "...", "status": "active",
      "launch_date": "2025-09-01", "monthly_price": 600,
      "session_duration_min": 90, "planned_threshold": 6,
      "packs": [{ "label": "Mensuel", "months": 1, "price": 600, "is_default": true }] }
  ],
  "students": [
    { "id": 1, "full_name": "...", "phone": "...", "group_code": "DE125",
      "status": "active", "enrolled_at": "2025-09-20" }
  ],
  "payments": [
    { "student_id": 1, "group_code": "DE125", "period_start": "2025-09-01",
      "period_end": "2025-09-30", "amount_due": 600, "amount_paid": 600,
      "status": "paid", "due_date": "2025-09-05", "method": "cash",
      "paid_at": "2025-09-05" }
  ]
}</pre>
                    </div>
                </details>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        Lancer l'import
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Results --}}
    @isset($results)
    @php
        $isDry     = isset($results['_dry_run']);
        $hasErrors = collect($results)->filter(fn($r) => is_array($r) && !empty($r['errors']))->isNotEmpty();
        $totalNew  = ($results['teachers']['created'] ?? 0)
                   + ($results['groups']['created']   ?? 0)
                   + ($results['students']['created']  ?? 0)
                   + ($results['payments']['created']  ?? 0);
    @endphp

    {{-- Summary banner --}}
    <div class="rounded-xl p-5 flex items-start gap-4
        {{ $isDry ? 'bg-amber-50 border border-amber-200' : ($hasErrors ? 'bg-red-50 border border-red-200' : 'bg-green-50 border border-green-200') }}">
        <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center
            {{ $isDry ? 'bg-amber-100' : ($hasErrors ? 'bg-red-100' : 'bg-green-100') }}">
            @if($isDry)
                <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            @elseif($hasErrors)
                <svg class="w-5 h-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            @else
                <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            @endif
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-semibold text-sm
                {{ $isDry ? 'text-amber-800' : ($hasErrors ? 'text-red-800' : 'text-green-800') }}">
                @if($isDry)
                    Simulation — aucune donnée enregistrée
                @elseif($hasErrors)
                    Import terminé avec des avertissements
                @else
                    Import réussi — {{ $totalNew }} enregistrement(s) créé(s)
                @endif
            </p>
            <p class="text-xs mt-0.5 {{ $isDry ? 'text-amber-600' : ($hasErrors ? 'text-red-600' : 'text-green-600') }}">
                @if(isset($data['meta']['source'])){{ $data['meta']['source'] }}@endif
                @if(isset($data['meta']['exported_at'])) · {{ $data['meta']['exported_at'] }}@endif
            </p>
        </div>
    </div>

    {{-- Stats grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['label'=>'Professeurs', 'key'=>'teachers', 'icon'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'color'=>'blue'],
            ['label'=>'Groupes',     'key'=>'groups',   'icon'=>'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 'color'=>'indigo'],
            ['label'=>'Étudiants',   'key'=>'students', 'icon'=>'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'color'=>'violet'],
            ['label'=>'Paiements',   'key'=>'payments', 'icon'=>'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', 'color'=>'emerald'],
        ] as $stat)
        @php $r = $results[$stat['key']]; @endphp
        <div class="card p-4 space-y-3">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-{{ $stat['color'] }}-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-{{ $stat['color'] }}-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $stat['icon'] }}"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-gray-500">{{ $stat['label'] }}</span>
            </div>
            <div class="space-y-1">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">{{ $isDry ? 'À créer' : 'Créés' }}</span>
                    <span class="font-semibold text-gray-800">{{ $r['created'] }}</span>
                </div>
                @if(isset($r['updated']))
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Mis à jour</span>
                    <span class="font-semibold text-gray-800">{{ $r['updated'] }}</span>
                </div>
                @endif
                @if(isset($r['skipped']))
                <div class="flex justify-between text-sm">
                    <span class="text-gray-400">Ignorés</span>
                    <span class="font-medium text-gray-400">{{ $r['skipped'] }}</span>
                </div>
                @endif
                @if(!empty($r['errors']))
                <div class="flex justify-between text-sm">
                    <span class="text-red-500">Erreurs</span>
                    <span class="font-semibold text-red-600">{{ count($r['errors']) }}</span>
                </div>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    {{-- Groups detail --}}
    @if(isset($data['groups']) && count($data['groups']))
    <div class="card">
        <div class="px-4 py-3 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-700">Groupes dans le fichier</h3>
        </div>
        <div class="divide-y divide-gray-50">
            @foreach($data['groups'] as $g)
            @php
                $studentCount = collect($data['students'])->where('group_code', $g['code'])->count();
                $activeCount  = collect($data['students'])->where('group_code', $g['code'])->where('status', 'active')->count();
                $payCount     = collect($data['payments'])->filter(fn($p) => collect($data['students'])->where('group_code', $g['code'])->pluck('id')->contains($p['student_id']))->count();
            @endphp
            <div class="px-4 py-3 flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 text-xs font-bold
                    {{ $g['level'] === 'A2' ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700' }}">
                    {{ $g['level'] }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-sm text-gray-800">{{ $g['code'] }}</span>
                        <span class="text-xs text-gray-400">{{ $g['teacher'] }}</span>
                        <span class="badge {{ $g['status'] === 'active' ? 'badge-success' : 'badge-gray' }}">{{ $g['status'] }}</span>
                    </div>
                    <div class="text-xs text-gray-400 mt-0.5">
                        {{ $g['course_name'] }} · {{ $g['monthly_price'] }} DH/mois · depuis {{ $g['launch_date'] ?? '—' }}
                    </div>
                </div>
                <div class="text-right flex-shrink-0">
                    <div class="text-sm font-semibold text-gray-700">{{ $studentCount }} étudiants</div>
                    <div class="text-xs text-gray-400">{{ $activeCount }} actifs · {{ $payCount }} paiements</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Errors --}}
    @if($hasErrors)
    <div class="card border-red-100">
        <div class="px-4 py-3 border-b border-red-100 bg-red-50 rounded-t-xl">
            <h3 class="text-sm font-semibold text-red-700">Erreurs détectées</h3>
        </div>
        <div class="divide-y divide-red-50">
            @foreach(['teachers','groups','students','payments'] as $section)
                @foreach($results[$section]['errors'] ?? [] as $err)
                <div class="px-4 py-2.5 flex gap-2 text-sm">
                    <span class="font-medium text-red-500 capitalize flex-shrink-0">{{ $section }} ·</span>
                    <span class="text-red-700">{{ $err }}</span>
                </div>
                @endforeach
            @endforeach
        </div>
    </div>
    @endif

    {{-- Actions --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('import.index') }}" class="btn-secondary">
            ← Nouvel import
        </a>
        @if(!$isDry)
        <a href="{{ route('groups.index') }}" class="btn-primary">
            Voir les groupes →
        </a>
        @else
        <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" class="hidden" id="confirm-form">
            @csrf
        </form>
        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
            Il s'agissait d'une simulation. Relancez sans cocher «&nbsp;Mode simulation&nbsp;» pour importer réellement.
        </p>
        @endif
    </div>

    @endisset

</div>
</x-layouts.app>
