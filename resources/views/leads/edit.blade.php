<x-layouts.app title="Modifier {{ $lead->full_name }}">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier {{ $lead->full_name }}</h1></div>
        <a href="{{ route('leads.show', $lead) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('leads.update', $lead) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $lead->full_name) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Téléphone *</label>
                        <input type="text" name="phone" value="{{ old('phone', $lead->phone) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', $lead->whatsapp_number) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Langue souhaitée</label>
                        <select name="language_interest" class="form-select">
                            <option value="">—</option>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}" @selected(old('language_interest', $lead->language_interest)===$l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Niveau souhaité</label>
                        <input type="text" name="desired_level" value="{{ old('desired_level', $lead->desired_level) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Source</label>
                        <select name="source" class="form-select">
                            <option value="">—</option>
                            @foreach(['facebook'=>'Facebook','instagram'=>'Instagram','referral'=>'Référence','website'=>'Site web','walk_in'=>'Passage','other'=>'Autre'] as $v=>$l)
                                <option value="{{ $v }}" @selected(old('source', $lead->source)===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $lead->email) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="3">{{ old('notes', $lead->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('leads.show', $lead) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
