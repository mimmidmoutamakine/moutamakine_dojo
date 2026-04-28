<x-layouts.app :title="isset($user) ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur'">

@php $editing = isset($user); @endphp

<div class="max-w-xl mx-auto">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('users.index') }}" class="btn-ghost btn-icon text-gray-400 hover:text-gray-700">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h1 class="text-xl font-bold text-gray-900">
            {{ $editing ? 'Modifier «'.$user->name.'»' : 'Nouvel utilisateur' }}
        </h1>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
        <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}"
              x-data="{ role: '{{ $editing ? ($user->roles->first()?->name ?? 'staff') : 'staff' }}' }">
            @csrf
            @if($editing) @method('PUT') @endif

            @if($errors->any())
                <div class="alert alert-danger mb-4 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nom complet <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}"
                               class="form-input" placeholder="Prénom Nom" required>
                    </div>

                    <div>
                        <label class="form-label">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"
                               class="form-input" required>
                    </div>

                    <div>
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}"
                               class="form-input" placeholder="06 XX XX XX XX">
                    </div>

                    <div>
                        <label class="form-label">Mot de passe {{ $editing ? '(laisser vide = inchangé)' : '' }} <span class="{{ $editing ? '' : 'text-red-500' }}">{{ $editing ? '' : '*' }}</span></label>
                        <input type="password" name="password"
                               class="form-input" placeholder="{{ $editing ? 'Nouveau mot de passe…' : 'Min. 6 caractères' }}"
                               {{ $editing ? '' : 'required' }}>
                    </div>

                    <div>
                        <label class="form-label">Confirmer le mot de passe</label>
                        <input type="password" name="password_confirmation"
                               class="form-input" placeholder="Répéter…">
                    </div>

                    <div class="col-span-2">
                        <label class="form-label">Rôle <span class="text-red-500">*</span></label>
                        <div class="flex gap-3 mt-1">
                            @foreach(['admin' => ['Admin','purple'], 'teacher' => ['Professeur','blue'], 'staff' => ['Staff','teal']] as $r => [$label, $color])
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="role" value="{{ $r }}" x-model="role"
                                           class="sr-only peer" {{ old('role', isset($user) ? $user->roles->first()?->name : 'staff') === $r ? 'checked' : '' }}>
                                    <div class="peer-checked:ring-2 peer-checked:ring-{{ $color }}-500 peer-checked:bg-{{ $color }}-50
                                                border border-gray-200 rounded-lg px-3 py-2.5 text-center transition-all hover:border-{{ $color }}-300">
                                        <p class="text-sm font-semibold text-{{ $color }}-700">{{ $label }}</p>
                                        <p class="text-[10px] text-gray-400 mt-0.5">
                                            @if($r === 'admin') Accès complet
                                            @elseif($r === 'teacher') Planning + Présences
                                            @else Gestion courante @endif
                                        </p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Teacher link (only visible when role = teacher) --}}
                    <div class="col-span-2" x-show="role === 'teacher'" x-transition>
                        <label class="form-label">Lier au profil enseignant</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">— Aucun profil lié —</option>
                            @foreach($availableTeachers as $t)
                                <option value="{{ $t->id }}"
                                    {{ old('teacher_id', isset($user) ? $user->teacher_id : '') == $t->id ? 'selected' : '' }}>
                                    {{ $t->full_name }}{{ $t->specialty ? ' ('.$t->specialty.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-400 mt-1">
                            Le professeur pourra voir ses groupes et gérer les présences.
                        </p>
                    </div>

                    @if($editing)
                        <div class="col-span-2 flex items-center gap-3">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                   class="rounded border-gray-300 text-blue-600"
                                   {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}>
                            <label for="is_active" class="text-sm text-gray-700 cursor-pointer">Compte actif</label>
                        </div>
                    @endif
                </div>

                <div class="flex gap-3 pt-2 border-t border-gray-100">
                    <button type="submit" class="btn-primary btn-sm">
                        {{ $editing ? 'Enregistrer les modifications' : 'Créer l\'utilisateur' }}
                    </button>
                    <a href="{{ route('users.index') }}" class="btn-secondary btn-sm">Annuler</a>
                </div>
            </div>
        </form>
    </div>
</div>

</x-layouts.app>
