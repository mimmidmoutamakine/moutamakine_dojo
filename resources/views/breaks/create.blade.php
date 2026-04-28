<x-layouts.app title="Pause / Vacances">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Ajouter une pause / vacances</h1></div>
        <a href="{{ url()->previous() }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('breaks.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label">Label *</label>
                    <input type="text" name="label" value="{{ old('label') }}" class="form-input" required placeholder="Vacances Ramadan, Jour férié…">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Début *</label>
                        <input type="date" name="starts_at" value="{{ old('starts_at') }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Fin *</label>
                        <input type="date" name="ends_at" value="{{ old('ends_at') }}" class="form-input" required>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Portée</label>
                        <select name="scope" class="form-select">
                            <option value="center" @selected(old('scope')==='center')>Centre entier</option>
                            <option value="group" @selected(old('scope')==='group')>Groupe spécifique</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Groupe (si portée groupe)</label>
                        <select name="group_id" class="form-select">
                            <option value="">—</option>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}" @selected(old('group_id', $selectedGroup?->id)==$g->id)>{{ $g->code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Séances manquées</label>
                        <input type="number" name="sessions_missed" value="{{ old('sessions_missed', 0) }}" class="form-input" min="0">
                    </div>
                    <div class="flex items-center gap-3 pt-6">
                        <input type="checkbox" name="needs_compensation" value="1" @checked(old('needs_compensation')) class="rounded border-gray-300" id="needs_comp">
                        <label for="needs_comp" class="text-sm">Nécessite compensation</label>
                    </div>
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea" rows="2">{{ old('notes') }}</textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ url()->previous() }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
