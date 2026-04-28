<x-layouts.app title="Nouvelle formation">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Nouvelle formation</h1></div>
        <a href="{{ route('formations.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('formations.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-input" required>
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Langue *</label>
                        <select name="language" class="form-select" required>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}" @selected(old('language')===$l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Niveau</label>
                        <input type="text" name="level" value="{{ old('level') }}" class="form-input" placeholder="A1, B2, Débutant…">
                    </div>
                    <div>
                        <label class="form-label">Code</label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Durée (semaines)</label>
                        <input type="number" name="duration_weeks" value="{{ old('duration_weeks') }}" class="form-input" min="1">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Prix de référence (Dh)</label>
                        <input type="number" name="reference_price" value="{{ old('reference_price') }}" class="form-input" step="0.01">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" rows="3">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Créer formation</button>
                    <a href="{{ route('formations.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
