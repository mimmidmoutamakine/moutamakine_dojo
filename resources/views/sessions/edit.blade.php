<x-layouts.app title="Modifier séance">
<div class="max-w-xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Modifier séance</h1>
            <p class="page-subtitle">{{ $session->group?->code }} · {{ $session->scheduled_at->format('d/m/Y H:i') }}</p>
        </div>
        <a href="{{ route('groups.sessions', $session->group_id) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('sessions.update', $session) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            @foreach(['intro'=>'Intro','regular'=>'Régulière','compensation'=>'Compensation','makeup'=>'Rattrapage'] as $v=>$l)
                                <option value="{{ $v }}" @selected(old('type', $session->type)===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Statut *</label>
                        <select name="status" class="form-select" required>
                            @foreach(['scheduled'=>'Planifiée','conducted'=>'Tenue','cancelled'=>'Annulée','skipped'=>'Sautée'] as $v=>$l)
                                <option value="{{ $v }}" @selected(old('status', $session->status)===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Date & heure *</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $session->scheduled_at->format('Y-m-d\TH:i')) }}" class="form-input" required>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Salle</label>
                        <select name="classroom_id" class="form-select">
                            <option value="">— Défaut du groupe —</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" @selected(old('classroom_id', $session->classroom_id)==$cls->id)>
                                    {{ $cls->name }} ({{ $cls->capacity }} places)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Sujet</label>
                        <input type="text" name="topic" value="{{ old('topic', $session->topic) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="2">{{ old('notes', $session->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('groups.sessions', $session->group_id) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
