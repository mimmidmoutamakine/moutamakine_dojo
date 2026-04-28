<x-layouts.app title="Modifier {{ $student->full_name }}">
<div class="max-w-2xl mx-auto space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Modifier {{ $student->full_name }}</h1>
        </div>
        <a href="{{ route('students.show', $student) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('students.update', $student) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $student->full_name) }}" class="form-input" required>
                        @error('full_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $student->phone) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', $student->whatsapp_number) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $student->email) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Tranche d'âge</label>
                        <select name="age_range" class="form-select">
                            <option value="">—</option>
                            @foreach(['6-10','11-15','16-20','21-30','31-45','45+'] as $a)
                                <option value="{{ $a }}" @selected(old('age_range', $student->age_range)===$a)>{{ $a }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Groupe *</label>
                        <select name="group_id" class="form-select" required>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}" @selected(old('group_id', $student->group_id)==$g->id)>
                                    {{ $g->code }} — {{ $g->language }} {{ $g->level }}
                                </option>
                            @endforeach
                        </select>
                        @error('group_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Date de naissance</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date', $student->birth_date?->format('Y-m-d')) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Adresse</label>
                        <input type="text" name="address" value="{{ old('address', $student->address) }}" class="form-input">
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-textarea" rows="3">{{ old('notes', $student->notes) }}</textarea>
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <a href="{{ route('students.show', $student) }}" class="btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-red-100">
        <div class="card-body flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-700">Supprimer cet étudiant</p>
                <p class="text-xs text-gray-400">Action irréversible.</p>
            </div>
            <form method="POST" action="{{ route('students.destroy', $student) }}"
                  onsubmit="return confirm('Supprimer {{ $student->full_name }} ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">Supprimer</button>
            </form>
        </div>
    </div>
</div>
</x-layouts.app>
