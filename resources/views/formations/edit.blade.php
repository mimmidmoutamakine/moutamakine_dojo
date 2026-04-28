<x-layouts.app title="Modifier {{ $formation->name }}">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier {{ $formation->name }}</h1></div>
        <a href="{{ route('formations.show', $formation) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('formations.update', $formation) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="name" value="{{ old('name', $formation->name) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Langue *</label>
                        <select name="language" class="form-select" required>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}" @selected(old('language',$formation->language)===$l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Niveau</label>
                        <input type="text" name="level" value="{{ old('level', $formation->level) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Durée (semaines)</label>
                        <input type="number" name="duration_weeks" value="{{ old('duration_weeks', $formation->duration_weeks) }}" class="form-input" min="1">
                    </div>
                    <div>
                        <label class="form-label">Prix référence (Dh)</label>
                        <input type="number" name="reference_price" value="{{ old('reference_price', $formation->reference_price) }}" class="form-input" step="0.01">
                    </div>
                    <div>
                        <label class="form-label">Statut</label>
                        <select name="is_active" class="form-select">
                            <option value="1" @selected($formation->is_active)>Actif</option>
                            <option value="0" @selected(!$formation->is_active)>Inactif</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" rows="3">{{ old('description', $formation->description) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('formations.show', $formation) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
