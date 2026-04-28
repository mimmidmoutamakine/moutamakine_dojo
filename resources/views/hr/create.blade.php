<x-layouts.app title="Nouveau profil RH">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Nouveau profil RH</h1></div>
        <a href="{{ route('hr.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('hr.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">CIN</label>
                        <input type="text" name="cin" value="{{ old('cin') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">CNSS</label>
                        <input type="text" name="cnss" value="{{ old('cnss') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Fonction</label>
                        <input type="text" name="role_title" value="{{ old('role_title') }}" class="form-input" placeholder="Enseignant, Admin…">
                    </div>
                    <div>
                        <label class="form-label">Type de contrat</label>
                        <input type="text" name="contract_type" value="{{ old('contract_type') }}" class="form-input" placeholder="CDI, CDD, Freelance…">
                    </div>
                    <div>
                        <label class="form-label">Date embauche</label>
                        <input type="date" name="hire_date" value="{{ old('hire_date') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Fin contrat</label>
                        <input type="date" name="contract_end" value="{{ old('contract_end') }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Salaire base (Dh)</label>
                        <input type="number" name="base_salary" value="{{ old('base_salary') }}" class="form-input" step="0.01">
                    </div>
                    <div>
                        <label class="form-label">RIB</label>
                        <input type="text" name="rib" value="{{ old('rib') }}" class="form-input">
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
                        <textarea name="notes" class="form-textarea" rows="2">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Créer profil</button>
                    <a href="{{ route('hr.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
