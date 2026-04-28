<x-layouts.app title="Modifier {{ $group->code }}">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Modifier {{ $group->code }}</h1>
        </div>
        <a href="{{ route('groups.show', $group) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('groups.update', $group) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" value="{{ old('code', $group->code) }}" class="form-input" required>
                        @error('code')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Langue *</label>
                        <select name="language" class="form-select" required>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}" @selected(old('language',$group->language)===$l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Niveau</label>
                        <input type="text" name="level" value="{{ old('level', $group->level) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Professeur *</label>
                        <select name="teacher_id" class="form-select" required>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}" @selected(old('teacher_id',$group->teacher_id)==$t->id)>{{ $t->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Salle par défaut</label>
                        <select name="classroom_id" class="form-select">
                            <option value="">— Aucune —</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" @selected(old('classroom_id',$group->classroom_id)==$cls->id)>
                                    {{ $cls->name }} ({{ $cls->capacity }} places)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Seuil d'étudiants</label>
                        <input type="number" name="planned_threshold" value="{{ old('planned_threshold', $group->planned_threshold) }}" class="form-input" min="1">
                    </div>
                    <div>
                        <label class="form-label">Prix mensuel (Dh) *</label>
                        <input type="number" name="monthly_price" value="{{ old('monthly_price', $group->monthly_price) }}" class="form-input" step="0.01" required>
                    </div>
                    <div>
                        <label class="form-label">Durée séance (min)</label>
                        <input type="number" name="session_duration_min" value="{{ old('session_duration_min', $group->session_duration_min) }}" class="form-input" min="30">
                    </div>
                    <div>
                        <label class="form-label">Date lancement</label>
                        <input type="date" name="launch_date" value="{{ old('launch_date', $group->launch_date?->format('Y-m-d')) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Date fin</label>
                        <input type="date" name="end_date" value="{{ old('end_date', $group->end_date?->format('Y-m-d')) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2">{{ old('notes', $group->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('groups.show', $group) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-red-100">
        <div class="card-body flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-700">Supprimer ce groupe</p>
                <p class="text-xs text-gray-400">Action irréversible. Tous les étudiants et paiements liés seront affectés.</p>
            </div>
            <form method="POST" action="{{ route('groups.destroy', $group) }}"
                  onsubmit="return confirm('Supprimer {{ $group->code }} ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">Supprimer</button>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
