<x-layouts.app title="Nouvelle campagne">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Nouvelle campagne</h1></div>
        <a href="{{ route('campaigns.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('campaigns.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label">Nom de la campagne *</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-input" required placeholder="Campagne DE-A1 Automne 2025">
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Groupe associé *</label>
                    <select name="group_id" class="form-select" required>
                        <option value="">Choisir un groupe…</option>
                        @foreach($groups as $g)
                            <option value="{{ $g->id }}" @selected(old('group_id')==$g->id)>{{ $g->code }} — {{ $g->language }} {{ $g->level }}</option>
                        @endforeach
                    </select>
                    @error('group_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Date de lancement</label>
                    <input type="date" name="started_at" value="{{ old('started_at') }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea" rows="2">{{ old('notes') }}</textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Créer campagne</button>
                    <a href="{{ route('campaigns.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
