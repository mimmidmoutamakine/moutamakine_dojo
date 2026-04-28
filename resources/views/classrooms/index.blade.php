<x-layouts.app title="Salles">
<div class="max-w-2xl mx-auto space-y-6">

    <div class="page-header">
        <div>
            <h1 class="page-title">Gestion des salles</h1>
            <p class="page-subtitle">Configurez les salles disponibles et leur capacité.</p>
        </div>
        <a href="{{ route('schedule.index') }}" class="btn-secondary btn-sm">← Planning</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    {{-- ── Existing classrooms ── --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-sm">Salles configurées</h3>
            <span class="text-xs text-gray-400">{{ $classrooms->count() }} salle(s)</span>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($classrooms as $cls)
                <div class="flex items-center gap-4 px-5 py-3"
                     x-data="{ editing: false, name: @js($cls->name), capacity: {{ $cls->capacity }} }">

                    {{-- View mode --}}
                    <div x-show="!editing" class="flex items-center gap-4 flex-1">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0
                                    {{ $cls->is_active ? 'bg-blue-50 text-blue-600' : 'bg-gray-100 text-gray-400' }}">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-gray-900">{{ $cls->name }}</p>
                            <p class="text-xs text-gray-400">
                                Capacité : <strong class="text-gray-700">{{ $cls->capacity }}</strong> élèves ·
                                {{ $cls->groups_count }} groupe(s) par défaut ·
                                @if(!$cls->is_active)
                                    <span class="text-orange-500 font-medium">Inactive</span>
                                @else
                                    <span class="text-emerald-600 font-medium">Active</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex gap-1.5 flex-shrink-0 items-center">
                            @if($cls->is_default)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">
                                    ★ Défaut centre
                                </span>
                            @else
                                <form method="POST" action="{{ route('classrooms.setDefault', $cls) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn-xs btn-ghost text-gray-400 hover:text-blue-600 hover:bg-blue-50"
                                            title="Définir comme salle par défaut du centre">
                                        ☆ Défaut
                                    </button>
                                </form>
                            @endif
                            <button @click="editing = true"
                                    class="btn-secondary btn-xs">Modifier</button>
                            <form method="POST" action="{{ route('classrooms.toggle', $cls) }}">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        class="btn-xs {{ $cls->is_active ? 'btn-ghost text-orange-500 hover:bg-orange-50' : 'btn-ghost text-emerald-600 hover:bg-emerald-50' }}">
                                    {{ $cls->is_active ? 'Désactiver' : 'Activer' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('classrooms.destroy', $cls) }}"
                                  onsubmit="return confirm('Supprimer {{ $cls->name }} ? Cette salle sera retirée de tous les groupes.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-xs btn-ghost text-red-400 hover:bg-red-50">✕</button>
                            </form>
                        </div>
                    </div>

                    {{-- Edit mode --}}
                    <form x-show="editing" method="POST" action="{{ route('classrooms.update', $cls) }}"
                          class="flex items-center gap-2 flex-1">
                        @csrf @method('PUT')
                        <input type="text" name="name" x-model="name"
                               class="form-input text-sm flex-1" placeholder="Nom de la salle" required maxlength="50">
                        <div class="flex items-center gap-1">
                            <input type="number" name="capacity" x-model="capacity"
                                   class="form-input text-sm w-20" min="1" max="200" required>
                            <span class="text-xs text-gray-400">élèves</span>
                        </div>
                        <button type="submit" class="btn-primary btn-xs">OK</button>
                        <button type="button" @click="editing = false" class="btn-secondary btn-xs">✕</button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-gray-400 italic text-sm">
                    Aucune salle configurée. Ajoutez votre première salle ci-dessous.
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── Add new classroom ── --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-sm">Ajouter une salle</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('classrooms.store') }}"
                  class="flex items-end gap-3 flex-wrap">
                @csrf
                <div class="flex-1 min-w-[160px]">
                    <label class="form-label">Nom de la salle *</label>
                    <input type="text" name="name" value="{{ old('name') }}"
                           class="form-input" placeholder="ex: Salle A" required maxlength="50">
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div class="w-36">
                    <label class="form-label">Capacité (élèves) *</label>
                    <input type="number" name="capacity" value="{{ old('capacity', 15) }}"
                           class="form-input" min="1" max="200" required>
                    @error('capacity')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary">Ajouter</button>
            </form>
        </div>
    </div>

    {{-- ── Info tip ── --}}
    <div class="bg-blue-50 border border-blue-100 rounded-xl px-4 py-3 text-xs text-blue-700 leading-relaxed">
        <strong>Priorité de la salle :</strong>
        <span class="font-semibold">Override séance</span> › <span class="font-semibold">Défaut groupe</span> › <span class="font-semibold">★ Défaut centre</span><br>
        Définissez un <strong>défaut centre</strong> (★) pour que toutes les séances aient automatiquement une salle,
        sans configuration par groupe. L'admin peut toujours surcharger au niveau d'un groupe ou d'une séance individuelle,
        et réinitialiser (✕) pour revenir au défaut. Les conflits (double réservation, capacité dépassée) sont détectés automatiquement.
    </div>

</div>
</x-layouts.app>
