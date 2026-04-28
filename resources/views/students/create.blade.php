<x-layouts.app title="Inscrire étudiant">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Inscrire un étudiant</h1>
        </div>
        <a href="{{ route('students.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('students.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-input" required>
                        @error('full_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-input" placeholder="0600000000">
                    </div>
                    <div>
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" class="form-input" placeholder="2126XXXXXXXX">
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
                    <div>
                        <label class="form-label">Groupe *</label>
                        <select name="group_id" class="form-select" required>
                            <option value="">Choisir un groupe…</option>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}" @selected(old('group_id', request('group_id'))==$g->id)>
                                    {{ $g->code }} — {{ $g->language }} {{ $g->level }}
                                </option>
                            @endforeach
                        </select>
                        @error('group_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Converti depuis lead</label>
                        <select name="lead_id" class="form-select">
                            <option value="">— Aucun —</option>
                            @foreach($leads as $lead)
                                <option value="{{ $lead->id }}" @selected(old('lead_id')==$lead->id)>{{ $lead->full_name }} ({{ $lead->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Date d'inscription</label>
                        <input type="date" name="enrolled_at" value="{{ old('enrolled_at', today()->format('Y-m-d')) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Date de naissance</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Adresse</label>
                        <input type="text" name="address" value="{{ old('address') }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="3">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Inscrire l'étudiant</button>
                    <a href="{{ route('students.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
