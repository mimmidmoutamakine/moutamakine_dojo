<x-layouts.app title="Nouveau coupon">
<div class="max-w-md mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Nouveau coupon</h1></div>
        <a href="{{ route('coupons.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('coupons.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label">Code *</label>
                    <input type="text" name="code" value="{{ old('code') }}" class="form-input font-mono" required placeholder="ETE2025" style="text-transform:uppercase">
                    @error('code')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Description</label>
                    <input type="text" name="description" value="{{ old('description') }}" class="form-input">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="fixed" @selected(old('type')==='fixed')>Fixe (Dh)</option>
                            <option value="percentage" @selected(old('type')==='percentage')>Pourcentage (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Valeur *</label>
                        <input type="number" name="value" value="{{ old('value') }}" class="form-input" step="0.01" required min="0">
                    </div>
                    <div>
                        <label class="form-label">Max usages</label>
                        <input type="number" name="max_uses" value="{{ old('max_uses') }}" class="form-input" min="1" placeholder="Illimité">
                    </div>
                    <div>
                        <label class="form-label">Expire le</label>
                        <input type="date" name="expires_at" value="{{ old('expires_at') }}" class="form-input">
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Créer coupon</button>
                    <a href="{{ route('coupons.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
