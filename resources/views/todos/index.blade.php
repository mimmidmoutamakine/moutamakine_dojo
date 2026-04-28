<x-layouts.app title="Tâches">
@php
    $quadrantBadge = [
        'q1' => 'bg-red-100 text-red-700 border-red-200',
        'q2' => 'bg-blue-100 text-blue-700 border-blue-200',
        'q3' => 'bg-amber-100 text-amber-700 border-amber-200',
        'q4' => 'bg-gray-100 text-gray-600 border-gray-200',
    ];
    $quadrantBorder = [
        'q1' => 'border-l-red-500',
        'q2' => 'border-l-blue-500',
        'q3' => 'border-l-amber-500',
        'q4' => 'border-l-gray-300',
    ];
    $quadrantRadio = [
        'q1' => ['checked' => 'border-red-500 bg-red-50 text-red-700',    'dot' => 'bg-red-500'],
        'q2' => ['checked' => 'border-blue-500 bg-blue-50 text-blue-700', 'dot' => 'bg-blue-500'],
        'q3' => ['checked' => 'border-amber-500 bg-amber-50 text-amber-700','dot'=> 'bg-amber-500'],
        'q4' => ['checked' => 'border-gray-400 bg-gray-50 text-gray-700', 'dot' => 'bg-gray-400'],
    ];
    $quadrantDot = [
        'q1' => 'bg-red-500',
        'q2' => 'bg-blue-500',
        'q3' => 'bg-amber-500',
        'q4' => 'bg-gray-400',
    ];
    $quadrantRing = [
        'q1' => 'ring-red-500',
        'q2' => 'ring-blue-500',
        'q3' => 'ring-amber-500',
        'q4' => 'ring-gray-400',
    ];
@endphp

<div class="space-y-5"
     x-data="{
         showDetail: false,
         quad: 'q2',
         quadCfg: {
             q1: { checked: 'border-red-500 bg-red-50 text-red-700' },
             q2: { checked: 'border-blue-500 bg-blue-50 text-blue-700' },
             q3: { checked: 'border-amber-500 bg-amber-50 text-amber-700' },
             q4: { checked: 'border-gray-400 bg-gray-50 text-gray-700' },
         }
     }">

    {{-- Page header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Tâches</h1>
            <p class="page-subtitle">
                {{ $todoItems->count() + $doingItems->count() }} en cours
                @if($todoItems->where('quadrant','q1')->count() > 0)
                    · <span class="text-red-600 font-semibold">{{ $todoItems->where('quadrant','q1')->count() }} urgentes</span>
                @endif
            </p>
        </div>
        {{-- Detailed add — for due date / notes --}}
        <button @click="showDetail = true" class="btn-secondary btn-sm gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Détaillée
        </button>
    </div>

    {{-- Eisenhower matrix legend --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="rounded-xl border border-red-200 bg-red-50 p-3">
            <div class="flex items-center gap-1.5 mb-0.5">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 flex-shrink-0"></span>
                <span class="text-xs font-bold text-red-700">Q1 — Faire maintenant</span>
            </div>
            <p class="text-[11px] text-red-400 pl-4">Urgent + Important</p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-3">
            <div class="flex items-center gap-1.5 mb-0.5">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-500 flex-shrink-0"></span>
                <span class="text-xs font-bold text-blue-700">Q2 — Planifier</span>
            </div>
            <p class="text-[11px] text-blue-400 pl-4">Important, pas urgent</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
            <div class="flex items-center gap-1.5 mb-0.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 flex-shrink-0"></span>
                <span class="text-xs font-bold text-amber-700">Q3 — Déléguer</span>
            </div>
            <p class="text-[11px] text-amber-400 pl-4">Urgent, pas important</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
            <div class="flex items-center gap-1.5 mb-0.5">
                <span class="w-2.5 h-2.5 rounded-full bg-gray-400 flex-shrink-0"></span>
                <span class="text-xs font-bold text-gray-600">Q4 — Éliminer</span>
            </div>
            <p class="text-[11px] text-gray-400 pl-4">Ni urgent ni important</p>
        </div>
    </div>

    {{-- ── Kanban board ── --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">

        {{-- À faire --}}
        <div class="card overflow-hidden transition-colors" x-data="{ adding: false, q: 'q2', over: 0 }"
             @dragover.prevent="over++"
             @dragleave="over = Math.max(0, over-1)"
             @drop.prevent="over = 0; handleDrop('todo', $el)"
             :class="over > 0 ? 'ring-2 ring-slate-400 bg-slate-50' : ''">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-2 bg-slate-50/60">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                <span class="text-sm font-bold text-slate-700">À faire</span>
                <span class="text-xs font-semibold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-full">{{ $todoItems->count() }}</span>
            </div>
            <div class="p-3 space-y-2 min-h-[60px]">
                @forelse($todoItems as $todo)
                    @include('todos._card', compact('todo','quadrantBadge','quadrantBorder'))
                @empty
                    <p class="py-4 text-center text-xs text-gray-300 italic" x-show="!adding">Aucune tâche</p>
                @endforelse

                {{-- Inline quick-add --}}
                @include('todos._inline_add', ['columnStatus' => 'todo', 'quadrantDot' => $quadrantDot, 'quadrantRing' => $quadrantRing])
            </div>
        </div>

        {{-- En cours --}}
        <div class="card overflow-hidden transition-colors" x-data="{ adding: false, q: 'q2', over: 0 }"
             @dragover.prevent="over++"
             @dragleave="over = Math.max(0, over-1)"
             @drop.prevent="over = 0; handleDrop('doing', $el)"
             :class="over > 0 ? 'ring-2 ring-indigo-400 bg-indigo-50/40' : ''">
            <div class="px-4 py-3 border-b border-indigo-100 flex items-center gap-2 bg-indigo-50/40">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                <span class="text-sm font-bold text-indigo-700">En cours</span>
                <span class="text-xs font-semibold text-indigo-400 bg-indigo-100 px-2 py-0.5 rounded-full">{{ $doingItems->count() }}</span>
            </div>
            <div class="p-3 space-y-2 min-h-[60px]">
                @forelse($doingItems as $todo)
                    @include('todos._card', compact('todo','quadrantBadge','quadrantBorder'))
                @empty
                    <p class="py-4 text-center text-xs text-gray-300 italic" x-show="!adding">Rien en cours</p>
                @endforelse

                @include('todos._inline_add', ['columnStatus' => 'doing', 'quadrantDot' => $quadrantDot, 'quadrantRing' => $quadrantRing])
            </div>
        </div>

        {{-- Terminé --}}
        <div class="card overflow-hidden transition-colors" x-data="{ adding: false, q: 'q2', over: 0 }"
             @dragover.prevent="over++"
             @dragleave="over = Math.max(0, over-1)"
             @drop.prevent="over = 0; handleDrop('done', $el)"
             :class="over > 0 ? 'ring-2 ring-emerald-400 bg-emerald-50/40' : ''">
            <div class="px-4 py-3 border-b border-emerald-100 flex items-center justify-between bg-emerald-50/40">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span class="text-sm font-bold text-emerald-700">Terminé</span>
                    <span class="text-xs font-semibold text-emerald-500 bg-emerald-100 px-2 py-0.5 rounded-full">{{ $doneItems->count() }}</span>
                </div>
                @if($doneItems->count() > 0)
                    <form method="POST" action="{{ route('todos.clearDone') }}"
                          onsubmit="return confirm('Supprimer les {{ $doneItems->count() }} tâche(s) terminée(s) ?')">
                        @csrf
                        <button type="submit" class="text-[10px] font-medium text-gray-400 hover:text-red-500 transition-colors">
                            Tout effacer
                        </button>
                    </form>
                @endif
            </div>
            <div class="p-3 space-y-2 min-h-[60px]">
                @forelse($doneItems as $todo)
                    @include('todos._card', compact('todo','quadrantBadge','quadrantBorder'))
                @empty
                    <p class="py-4 text-center text-xs text-gray-300 italic" x-show="!adding">Rien de terminé</p>
                @endforelse

                @include('todos._inline_add', ['columnStatus' => 'done', 'quadrantDot' => $quadrantDot, 'quadrantRing' => $quadrantRing])
            </div>
        </div>

    </div>

    {{-- ── Detailed create modal (for due date / notes) ── --}}
    <div x-show="showDetail"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-4"
         @click.self="showDetail = false" @keydown.escape.window="showDetail = false">

        <div x-show="showDetail"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-4"
             class="bg-white rounded-2xl shadow-2xl w-full max-w-md">

            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-base font-bold text-gray-900">Nouvelle tâche — détaillée</h2>
                <button @click="showDetail = false"
                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('todos.store') }}" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="form-label">Titre <span class="text-red-500">*</span></label>
                    <input type="text" name="title" class="form-input w-full" placeholder="Que faut-il faire ?" required autofocus>
                </div>
                <div>
                    <label class="form-label mb-2">Priorité</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach(\App\Models\Todo::QUADRANTS as $qKey => $qCfg)
                            <label class="cursor-pointer" @click="quad = '{{ $qKey }}'">
                                <input type="radio" name="quadrant" value="{{ $qKey }}" @checked($qKey === 'q2') class="sr-only">
                                <span class="flex items-center gap-2 px-3 py-2.5 rounded-xl border-2 text-xs font-semibold transition-all select-none cursor-pointer"
                                      :class="quad === '{{ $qKey }}' ? '{{ $quadrantRadio[$qKey]['checked'] }}' : 'border-gray-200 text-gray-500 bg-white'">
                                    <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $quadrantRadio[$qKey]['dot'] }}"></span>
                                    <span>
                                        <span class="block font-bold">{{ $qCfg['short'] }}</span>
                                        <span class="block font-normal text-[10px] opacity-70">{{ $qCfg['label'] }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="form-label">Échéance <span class="text-gray-400 font-normal">(optionnel)</span></label>
                    <input type="date" name="due_date" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Notes <span class="text-gray-400 font-normal">(optionnel)</span></label>
                    <textarea name="notes" rows="2" class="form-input w-full resize-none" placeholder="Détails…"></textarea>
                </div>
                <div class="flex gap-3 pt-1">
                    <button type="submit" class="btn-primary flex-1 justify-center">Ajouter</button>
                    <button type="button" @click="showDetail = false" class="btn-secondary px-4">Annuler</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
const _csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function patchTodo(id, data) {
    return fetch(`/todos/${id}`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': _csrfToken() },
        body: JSON.stringify(data),
    });
}

async function handleDrop(targetStatus, columnEl) {
    const draggedId      = window.__dragging;
    const draggingStatus = window.__draggingStatus;
    const overCardId     = window.__dragOverCard;

    window.__dragging      = null;
    window.__draggingStatus = null;
    window.__dragOverCard  = null;

    if (!draggedId) return;

    const sameColumn = draggingStatus === targetStatus;

    if (sameColumn && overCardId && overCardId != draggedId) {
        // ── Reorder within same column ──
        const draggedEl = document.querySelector(`[data-todo-id="${draggedId}"]`);
        const targetEl  = document.querySelector(`[data-todo-id="${overCardId}"]`);
        if (draggedEl && targetEl) {
            targetEl.parentNode.insertBefore(draggedEl, targetEl);
            const ids = [...columnEl.querySelectorAll('[data-todo-id]')].map(el => +el.dataset.todoId);
            await fetch('/todos/reorder', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': _csrfToken() },
                body: JSON.stringify({ ids }),
            });
        }
    } else if (!sameColumn) {
        // ── Move to different column ──
        await patchTodo(draggedId, { status: targetStatus });
        location.reload();
    }
}
</script>
</x-layouts.app>
