<x-layouts.app title="Nouvel achat">
<div class="max-w-3xl mx-auto space-y-5" x-data="{
    items: [{ stock_item_id: '', item_name: '', quantity: 1, unit_price: 0 }],
    addItem() { this.items.push({ stock_item_id: '', item_name: '', quantity: 1, unit_price: 0 }); },
    removeItem(i) { this.items.splice(i, 1); },
    get total() { return this.items.reduce((s,i) => s + (i.quantity * i.unit_price), 0); }
}">
    <div class="page-header">
        <div><h1 class="page-title">Nouvel achat</h1></div>
        <a href="{{ route('purchases.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <form method="POST" action="{{ route('purchases.store') }}">
        @csrf

        <div class="card mb-4">
            <div class="card-header"><h3 class="font-semibold text-sm">Informations</h3></div>
            <div class="card-body grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="form-label">Étudiant *</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">Choisir un étudiant…</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}" @selected(old('student_id', $student?->id)==$s->id)>{{ $s->full_name }} @if($s->group) ({{ $s->group->code }}) @endif</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Date *</label>
                    <input type="date" name="purchased_at" value="{{ old('purchased_at', today()->format('Y-m-d')) }}" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">Méthode de paiement</label>
                    <select name="method" class="form-select">
                        @foreach(['cash'=>'Espèces','bank'=>'Virement','mobile'=>'Mobile','cheque'=>'Chèque'] as $v=>$l)
                            <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Montant payé (Dh)</label>
                    <input type="number" name="amount_paid" value="{{ old('amount_paid', 0) }}" class="form-input" step="0.01" min="0">
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" class="form-input">
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="font-semibold text-sm">Articles</h3>
                <button type="button" @click="addItem()" class="btn-secondary btn-xs">+ Article</button>
            </div>
            <div class="card-body space-y-3">
                <template x-for="(item, i) in items" :key="i">
                    <div class="flex gap-3 items-end">
                        <div class="w-48">
                            <label class="form-label text-xs">Article stock</label>
                            <select :name="`items[${i}][stock_item_id]`" x-model="item.stock_item_id"
                                    @change="let opt = $el.options[$el.selectedIndex]; item.item_name = opt.dataset.name || ''; item.unit_price = parseFloat(opt.dataset.price || 0);"
                                    class="form-select text-xs">
                                <option value="">— Libre —</option>
                                @foreach($stockItems as $si)
                                    <option value="{{ $si->id }}" data-name="{{ $si->name }}" data-price="{{ $si->unit_price }}">{{ $si->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex-1">
                            <label class="form-label text-xs">Nom *</label>
                            <input type="text" :name="`items[${i}][item_name]`" x-model="item.item_name" class="form-input text-xs" required>
                        </div>
                        <div class="w-20">
                            <label class="form-label text-xs">Qté</label>
                            <input type="number" :name="`items[${i}][quantity]`" x-model.number="item.quantity" class="form-input text-xs" min="1">
                        </div>
                        <div class="w-24">
                            <label class="form-label text-xs">Prix unit.</label>
                            <input type="number" :name="`items[${i}][unit_price]`" x-model.number="item.unit_price" class="form-input text-xs" step="0.01" min="0">
                        </div>
                        <div class="w-24 text-right pb-2">
                            <span class="text-sm font-semibold" x-text="(item.quantity * item.unit_price).toLocaleString() + ' Dh'"></span>
                        </div>
                        <button type="button" @click="removeItem(i)" class="btn-danger btn-xs pb-2" x-show="items.length > 1">✕</button>
                    </div>
                </template>

                <div class="pt-3 border-t flex justify-end">
                    <p class="text-base font-bold">Total : <span x-text="total.toLocaleString() + ' Dh'"></span></p>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary">Enregistrer l'achat</button>
            <a href="{{ route('purchases.index') }}" class="btn-secondary">Annuler</a>
        </div>
    </form>
</div>
</x-layouts.app>
