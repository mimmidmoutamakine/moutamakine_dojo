<x-layouts.app title="Modifier {{ $teacher->full_name }}">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Modifier {{ $teacher->full_name }}</h1>
        </div>
        <a href="{{ route('teachers.show', $teacher) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('teachers.update', $teacher) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $teacher->full_name) }}" class="form-input" required>
                        @error('full_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $teacher->phone) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $teacher->email) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Spécialité</label>
                        <input type="text" name="specialty" value="{{ old('specialty', $teacher->specialty) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Modèle de salaire</label>
                        <select name="salary_model" class="form-select">
                            <option value="fixed" @selected(old('salary_model', $teacher->salary_model)==='fixed')>Salaire fixe mensuel</option>
                            <option value="percentage" @selected(old('salary_model', $teacher->salary_model)==='percentage')>Pourcentage du CA</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Méthode de paiement</label>
                        <select name="payment_method" class="form-select">
                            @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile'] as $v=>$l)
                                <option value="{{ $v }}" @selected(old('payment_method', $teacher->payment_method)===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Statut</label>
                        <select name="is_active" class="form-select">
                            <option value="1" @selected($teacher->is_active)>Actif</option>
                            <option value="0" @selected(!$teacher->is_active)>Inactif</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">RIB / IBAN</label>
                        <input type="text" name="rib" value="{{ old('rib', $teacher->rib) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="3">{{ old('notes', $teacher->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('teachers.show', $teacher) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-red-100">
        <div class="card-body">
            <p class="text-sm font-medium text-gray-700 mb-3">Zone dangereuse</p>
            <form method="POST" action="{{ route('teachers.destroy', $teacher) }}"
                  onsubmit="return confirm('Supprimer {{ $teacher->full_name }} ? Cette action est irréversible.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">Supprimer professeur</button>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
