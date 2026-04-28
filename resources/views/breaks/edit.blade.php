<x-layouts.app title="Modifier pause">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier : {{ $break->label }}</h1></div>
        <a href="{{ url()->previous() }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('breaks.update', $break) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label">Label *</label>
                    <input type="text" name="label" value="{{ old('label', $break->label) }}" class="form-input" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Début *</label>
                        <input type="date" name="starts_at" value="{{ old('starts_at', $break->starts_at->format('Y-m-d')) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Fin *</label>
                        <input type="date" name="ends_at" value="{{ old('ends_at', $break->ends_at->format('Y-m-d')) }}" class="form-input" required>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Séances manquées</label>
                        <input type="number" name="sessions_missed" value="{{ old('sessions_missed', $break->sessions_missed) }}" class="form-input" min="0">
                    </div>
                    <div class="flex items-center gap-3 pt-6">
                        <input type="checkbox" name="needs_compensation" value="1" @checked($break->needs_compensation) class="rounded border-gray-300" id="needs_comp">
                        <label for="needs_comp" class="text-sm">Nécessite compensation</label>
                    </div>
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea" rows="2">{{ old('notes', $break->notes) }}</textarea>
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
