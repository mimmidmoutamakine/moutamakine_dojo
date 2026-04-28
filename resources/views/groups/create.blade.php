<x-layouts.app title="Créer groupe">
<div class="max-w-3xl mx-auto space-y-5">
    <div class="page-header">
        <div><h1 class="page-title">Créer un groupe</h1></div>
        <a href="{{ route('groups.index') }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    <form method="POST" action="{{ route('groups.store') }}" x-data="groupForm()">
        @csrf

        {{-- ── Type picker ── --}}
        <div class="card mb-4">
            <div class="card-header"><h3 class="font-semibold text-sm">Type de cours</h3></div>
            <div class="card-body flex gap-3">
                <label class="flex-1 cursor-pointer">
                    <input type="radio" name="type" value="language" x-model="type" @change="onTypeChange()" class="sr-only">
                    <div :class="type==='language' ? 'ring-2 ring-blue-500 bg-blue-50' : 'hover:bg-gray-50'"
                         class="border border-gray-200 rounded-xl p-4 text-center transition-all">
                        <div class="text-2xl mb-1">🗣️</div>
                        <p class="text-sm font-semibold text-gray-800">Cours de langue</p>
                        <p class="text-xs text-gray-400 mt-0.5">Allemand, Français, Anglais…</p>
                    </div>
                </label>
                <label class="flex-1 cursor-pointer">
                    <input type="radio" name="type" value="misc" x-model="type" @change="onTypeChange()" class="sr-only">
                    <div :class="type==='misc' ? 'ring-2 ring-purple-500 bg-purple-50' : 'hover:bg-gray-50'"
                         class="border border-gray-200 rounded-xl p-4 text-center transition-all">
                        <div class="text-2xl mb-1">💻</div>
                        <p class="text-sm font-semibold text-gray-800">Autre formation</p>
                        <p class="text-xs text-gray-400 mt-0.5">Informatique, Infographie…</p>
                    </div>
                </label>
            </div>
        </div>

        {{-- ── Identity ── --}}
        <div class="card mb-4">
            <div class="card-header"><h3 class="font-semibold text-sm">Identification</h3></div>
            <div class="card-body space-y-4">

                {{-- Language picker --}}
                <template x-if="type === 'language'">
                    <div>
                        <label class="form-label">Langue *</label>
                        <div class="flex gap-2 flex-wrap">
                            @foreach(['DE'=>'de','FR'=>'fr','EN'=>'gb','AR'=>'ma','ES'=>'es','IT'=>'it'] as $code => $iso)
                            <label class="cursor-pointer">
                                <input type="radio" name="language" value="{{ $code }}"
                                       x-model="language" @change="applyDefaults()" class="sr-only">
                                <div :class="language==='{{ $code }}' ? 'ring-2 ring-blue-500 bg-blue-50 scale-105' : 'hover:bg-gray-50'"
                                     class="border border-gray-200 rounded-xl px-4 py-2.5 text-center transition-all min-w-[60px]">
                                    <div class="flex justify-center">
                                        <img src="https://flagcdn.com/32x24/{{ $iso }}.png"
                                             srcset="https://flagcdn.com/64x48/{{ $iso }}.png 2x"
                                             width="32" height="24" alt="{{ $code }}"
                                             class="rounded shadow-sm">
                                    </div>
                                    <p class="text-xs font-bold mt-1">{{ $code }}</p>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                </template>

                {{-- Misc name --}}
                <template x-if="type === 'misc'">
                    <div>
                        <label class="form-label">Nom du cours *</label>
                        <input type="text" name="course_name" x-model="course_name" class="form-input max-w-sm"
                               placeholder="ex: Informatique bureautique, Infographie…">
                    </div>
                </template>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Code groupe *</label>
                        <input type="text" name="code" x-model="code" class="form-input"
                               placeholder="DE-A1-2025" required>
                        @error('code')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Professeur *</label>
                        <select name="teacher_id" id="teacherSelect" class="form-select" required>
                            <option value="">Choisir un prof…</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}"
                                        data-salary-model="{{ $t->salary_model }}"
                                        @selected(old('teacher_id')==$t->id)>{{ $t->full_name }}</option>
                            @endforeach
                        </select>
                        @error('teacher_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Salle par défaut</label>
                        <select name="classroom_id" class="form-select">
                            <option value="">— Aucune —</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}" @selected(old('classroom_id')==$cls->id)>
                                    {{ $cls->name }} ({{ $cls->capacity }} places)
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Date de lancement</label>
                        <input type="date" name="launch_date" class="form-input" value="{{ old('launch_date') }}">
                    </div>
                    <div>
                        <label class="form-label">Max étudiants</label>
                        <input type="number" name="planned_threshold" value="{{ old('planned_threshold', 8) }}"
                               class="form-input" min="1" max="50">
                    </div>
                    <div>
                        <label class="form-label">Durée séance (min)</label>
                        <input type="number" name="session_duration_min" value="{{ old('session_duration_min', 90) }}"
                               class="form-input" min="30">
                    </div>
                    <div>
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-input" placeholder="Optionnel…">
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Level progression ── --}}
        <div class="card mb-4">
            <div class="card-header">
                <div>
                    <h3 class="font-semibold text-sm">Progression des niveaux</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Définissez chaque niveau, sa durée, son prix et son pack optionnel.</p>
                </div>
                <button type="button" @click="addLevel()" class="btn-secondary btn-xs">+ Niveau</button>
            </div>
            <div class="card-body">

                {{-- Column headers --}}
                <div class="grid grid-cols-12 gap-2 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 px-1">
                    <div class="col-span-1 text-center">Départ</div>
                    <div class="col-span-2">Niveau</div>
                    <div class="col-span-2">Durée (mois)</div>
                    <div class="col-span-3">Prix / mois (Dh)</div>
                    <div class="col-span-3">Pack niveau (Dh)</div>
                    <div class="col-span-1"></div>
                </div>

                <div class="space-y-2">
                    <template x-for="(lv, i) in levels" :key="i">
                        <div class="grid grid-cols-12 gap-2 items-center bg-gray-50 rounded-lg p-2">

                            {{-- Start radio --}}
                            <div class="col-span-1 flex justify-center">
                                <input type="radio" name="_start_level" :value="i"
                                       x-model="startIdx"
                                       @change="updateStartFlags()"
                                       class="w-4 h-4 text-blue-600"
                                       title="Niveau de départ">
                                <input type="hidden" :name="`levels[${i}][is_start]`"
                                       :value="parseInt(startIdx)===i ? '1' : '0'">
                            </div>

                            {{-- Level name --}}
                            <div class="col-span-2">
                                <input type="text" :name="`levels[${i}][level]`"
                                       x-model="lv.level"
                                       class="form-input text-sm font-bold"
                                       :class="`text-${levelColor(lv.level)}-600`"
                                       placeholder="A1">
                            </div>

                            {{-- Months --}}
                            <div class="col-span-2">
                                <input type="number" :name="`levels[${i}][months]`"
                                       x-model="lv.months"
                                       class="form-input text-sm" min="1" max="36">
                            </div>

                            {{-- Monthly price --}}
                            <div class="col-span-3">
                                <div class="relative">
                                    <input type="number" :name="`levels[${i}][monthly_price]`"
                                           x-model="lv.monthly_price"
                                           class="form-input text-sm pr-10" step="0.01">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-xs text-gray-400">Dh</span>
                                </div>
                                <p class="text-xs text-gray-400 mt-0.5"
                                   x-text="`Total: ${(lv.months * lv.monthly_price).toLocaleString()} Dh`"></p>
                            </div>

                            {{-- Pack price --}}
                            <div class="col-span-3">
                                <div class="relative">
                                    <input type="number" :name="`levels[${i}][pack_price]`"
                                           x-model="lv.pack_price"
                                           class="form-input text-sm pr-10" step="0.01"
                                           placeholder="optionnel">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-xs text-gray-400">Dh</span>
                                </div>
                                <p class="text-xs mt-0.5"
                                   x-show="lv.pack_price > 0 && lv.months > 0 && lv.monthly_price > 0"
                                   :class="lv.pack_price < lv.months * lv.monthly_price ? 'text-emerald-600' : 'text-orange-500'"
                                   x-text="lv.pack_price < lv.months * lv.monthly_price
                                        ? `Économie: ${(lv.months * lv.monthly_price - lv.pack_price).toLocaleString()} Dh`
                                        : 'Pas de réduction'"></p>
                            </div>

                            {{-- Remove --}}
                            <div class="col-span-1 flex justify-center">
                                <button type="button" @click="levels.splice(i,1)"
                                        x-show="levels.length > 1"
                                        class="text-gray-300 hover:text-red-500 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Summary --}}
                <div class="mt-3 pt-3 border-t border-gray-100 flex gap-6 text-xs text-gray-500">
                    <span>
                        Total durée :
                        <strong class="text-gray-900" x-text="levels.reduce((s,l)=>s+parseInt(l.months||0),0) + ' mois'"></strong>
                    </span>
                    <span>
                        Niveaux :
                        <strong class="text-gray-900" x-text="levels.length"></strong>
                    </span>
                </div>
            </div>
        </div>

        {{-- ── Teacher compensation ── --}}
        <div class="card mb-4" id="compensationCard">
            <div class="card-header"><h3 class="font-semibold text-sm">Compensation professeur</h3></div>
            <div class="card-body">
                <input type="hidden" name="compensation_model" id="compensationModel" value="">

                {{-- Fixed salary --}}
                <div id="compFixed" class="hidden">
                    <label class="form-label">Salaire fixe mensuel (Dh)</label>
                    <input type="number" name="compensation_amount" id="compAmountInput"
                           class="form-input w-48" step="0.01" min="0" placeholder="0">
                    <p class="text-xs text-gray-400 mt-1">Montant versé chaque mois quel que soit le nombre d'étudiants.</p>
                </div>

                {{-- Percentage salary --}}
                <div id="compPercentage" class="hidden">
                    <label class="form-label">Pourcentage du CA (%)</label>
                    <input type="number" name="compensation_percentage" id="compPctInput"
                           class="form-input w-32" step="0.1" min="0" max="100" placeholder="0">
                    <p class="text-xs text-gray-400 mt-1">Calculé sur les paiements étudiants encaissés dans le mois.</p>
                </div>

                <p id="compNone" class="text-xs text-gray-400 italic">Sélectionnez un professeur pour configurer sa compensation.</p>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary">Créer le groupe</button>
            <a href="{{ route('groups.index') }}" class="btn-secondary">Annuler</a>
        </div>
    </form>
</div>

<script>
function groupForm() {
    const LEVEL_COLORS = { A1:'emerald', A2:'teal', B1:'blue', B2:'indigo', C1:'purple', C2:'rose' };

    const DEFAULTS = {
        DE: [
            { level:'A1', months:3, monthly_price:600, pack_price:1500 },
            { level:'A2', months:2, monthly_price:800, pack_price:1500 },
            { level:'B1', months:2, monthly_price:800, pack_price:1500 },
            { level:'B2', months:2, monthly_price:800, pack_price:1500 },
            { level:'C1', months:2, monthly_price:800, pack_price:1500 },
            { level:'C2', months:2, monthly_price:800, pack_price:1500 },
        ],
    };

    return {
        type:     'language',
        language: 'DE',
        course_name: '',
        code:     '',
        startIdx: 0,
        levels:   [],

        levelColor(lvl) {
            const key = (lvl||'').toUpperCase().substring(0,2);
            return LEVEL_COLORS[key] || 'gray';
        },

        suggestCode() {
            const year = new Date().getFullYear();
            if (this.type === 'language') {
                this.code = `${this.language}-${this.levels[this.startIdx]?.level||''}-${year}`;
            }
        },

        applyDefaults() {
            const defs = DEFAULTS[this.language];
            if (defs) {
                this.levels = defs.map(d => ({ ...d }));
            } else {
                this.levels = [{ level:'A1', months:2, monthly_price:600, pack_price:'' }];
            }
            this.startIdx = 0;
            this.suggestCode();
        },

        onTypeChange() {
            if (this.type === 'language') this.applyDefaults();
            else this.levels = [{ level:'Niveau 1', months:3, monthly_price:500, pack_price:'' }];
        },

        addLevel() {
            const last = this.levels[this.levels.length - 1];
            this.levels.push({
                level:         '',
                months:        last?.months || 2,
                monthly_price: last?.monthly_price || 800,
                pack_price:    last?.pack_price || '',
            });
        },

        updateStartFlags() {
            this.suggestCode();
        },

        init() {
            this.applyDefaults();
        }
    };
}
</script>

<script>
(function () {
    const teacherSel   = document.getElementById('teacherSelect');
    const modelInput   = document.getElementById('compensationModel');
    const fixedDiv     = document.getElementById('compFixed');
    const pctDiv       = document.getElementById('compPercentage');
    const noneMsg      = document.getElementById('compNone');

    function syncComp() {
        const opt   = teacherSel.options[teacherSel.selectedIndex];
        const model = opt ? opt.dataset.salaryModel : '';

        fixedDiv.classList.add('hidden');
        pctDiv.classList.add('hidden');
        noneMsg.classList.add('hidden');

        if (model === 'fixed') {
            modelInput.value = 'fixed_monthly';
            fixedDiv.classList.remove('hidden');
        } else if (model === 'percentage') {
            modelInput.value = 'percentage_revenue';
            pctDiv.classList.remove('hidden');
        } else {
            modelInput.value = '';
            noneMsg.classList.remove('hidden');
        }
    }

    teacherSel.addEventListener('change', syncComp);
    syncComp(); // run on page load (handles old() repopulation)
})();
</script>
</x-layouts.app>
