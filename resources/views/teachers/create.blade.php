<x-layouts.app title="Nouveau professeur">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Nouveau professeur</h1>
        </div>
        <a href="{{ route('teachers.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('teachers.store') }}" class="space-y-4">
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
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Spécialité / Langues enseignées</label>
                        <input type="text" name="specialty" value="{{ old('specialty') }}" class="form-input" placeholder="Allemand, Anglais…">
                    </div>
                    <div>
                        <label class="form-label">Modèle de salaire</label>
                        <select name="salary_model" class="form-select">
                            <option value="fixed" @selected(old('salary_model','fixed')==='fixed')>Salaire fixe mensuel</option>
                            <option value="percentage" @selected(old('salary_model')==='percentage')>Pourcentage du CA</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Méthode de paiement</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Espèces</option>
                            <option value="bank">Virement</option>
                            <option value="mobile">Mobile</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">RIB / IBAN</label>
                        <input type="text" name="rib" value="{{ old('rib') }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="3">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Créer professeur</button>
                    <a href="{{ route('teachers.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
