<x-layouts.app title="Nouveau lead">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Nouveau lead</h1></div>
        <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('leads.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-input" required>
                        @error('full_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Téléphone *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-input" required placeholder="0600000000">
                        @error('phone')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" class="form-input" placeholder="2126XXXXXXXX">
                    </div>
                    <div>
                        <label class="form-label">Langue souhaitée</label>
                        <select name="language_interest" class="form-select">
                            <option value="">—</option>
                            @foreach(['DE','FR','EN','AR','ES','IT'] as $l)
                                <option value="{{ $l }}" @selected(old('language_interest')===$l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Niveau souhaité</label>
                        <input type="text" name="desired_level" value="{{ old('desired_level') }}" class="form-input" placeholder="Débutant, A1, B2…">
                    </div>
                    <div>
                        <label class="form-label">Source</label>
                        <select name="source" class="form-select">
                            <option value="">—</option>
                            @foreach(['facebook'=>'Facebook','instagram'=>'Instagram','referral'=>'Référence','website'=>'Site web','walk_in'=>'Passage','other'=>'Autre'] as $v=>$l)
                                <option value="{{ $v }}" @selected(old('source')===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Tranche d'âge</label>
                        <select name="age_range" class="form-select">
                            <option value="">—</option>
                            @foreach(['6-10','11-15','16-20','21-30','31-45','45+'] as $a)
                                <option value="{{ $a }}" @selected(old('age_range')===$a)>{{ $a }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="3">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Créer le lead</button>
                    <a href="{{ route('leads.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
