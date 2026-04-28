<x-layouts.app title="Planifier séance — {{ $group->code }}">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Planifier une séance</h1>
            <p class="page-subtitle">Groupe {{ $group->code }}</p>
        </div>
        <a href="{{ route('groups.sessions', $group) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('sessions.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="group_id" value="{{ $group->id }}">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="intro">Intro</option>
                            <option value="regular" selected>Régulière</option>
                            <option value="compensation">Compensation</option>
                            <option value="makeup">Rattrapage</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Date & heure *</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Durée (min)</label>
                        <input type="number" name="duration_min" value="{{ old('duration_min', $group->session_duration_min ?? 90) }}" class="form-input" min="30">
                    </div>
                    <div>
                        <label class="form-label">Salle</label>
                        <select name="classroom_id" class="form-select">
                            <option value="">— Défaut du groupe —</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" @selected(old('classroom_id')==$cls->id)>
                                    {{ $cls->name }} ({{ $cls->capacity }} places)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Sujet</label>
                        <input type="text" name="topic" value="{{ old('topic') }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Planifier la séance</button>
                    <a href="{{ route('groups.sessions', $group) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
