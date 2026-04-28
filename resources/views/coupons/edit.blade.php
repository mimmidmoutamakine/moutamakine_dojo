<x-layouts.app title="Modifier {{ $coupon->code }}">
<div class="max-w-md mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Modifier {{ $coupon->code }}</h1></div>
        <a href="{{ route('coupons.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('coupons.update', $coupon) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label">Code</label>
                    <input type="text" value="{{ $coupon->code }}" class="form-input font-mono bg-gray-50" disabled>
                </div>
                <div>
                    <label class="form-label">Description</label>
                    <input type="text" name="description" value="{{ old('description', $coupon->description) }}" class="form-input">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Valeur *</label>
                        <input type="number" name="value" value="{{ old('value', $coupon->value) }}" class="form-input" step="0.01" required min="0">
                    </div>
                    <div>
                        <label class="form-label">Max usages</label>
                        <input type="number" name="max_uses" value="{{ old('max_uses', $coupon->max_uses) }}" class="form-input" min="1" placeholder="Illimité">
                    </div>
                    <div>
                        <label class="form-label">Expire le</label>
                        <input type="date" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d')) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Actif</label>
                        <select name="is_active" class="form-select">
                            <option value="1" @selected($coupon->is_active)>Oui</option>
                            <option value="0" @selected(!$coupon->is_active)>Non</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('coupons.index') }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
