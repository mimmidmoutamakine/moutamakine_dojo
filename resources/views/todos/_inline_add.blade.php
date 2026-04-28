{{--
  Variables expected from @include:
    $columnStatus   — 'todo' | 'doing' | 'done'
    $quadrantDot    — array of q => bg-* class
    $quadrantRing   — array of q => ring-* class
  Inherits from column x-data: { adding, q }
--}}

<div class="mt-1">

    {{-- Collapsed: "+ Ajouter" button --}}
    <button type="button"
            x-show="!adding"
            @click="adding = true; $nextTick(() => $refs.newTitle_{{ $columnStatus }}.focus())"
            class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs text-gray-400 hover:text-gray-600 hover:bg-gray-100/70 transition-colors group">
        <svg class="w-3.5 h-3.5 text-gray-300 group-hover:text-gray-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Ajouter une tâche
    </button>

    {{-- Expanded: inline card form --}}
    <form x-show="adding"
          x-transition
          method="POST"
          action="{{ route('todos.store') }}"
          @keydown.escape.window="adding = false; q = 'q2'"
          class="rounded-xl border border-indigo-200 bg-white shadow-sm overflow-hidden">
        @csrf
        <input type="hidden" name="status"   value="{{ $columnStatus }}">
        <input type="hidden" name="quadrant" :value="q">

        {{-- Title textarea --}}
        <textarea x-ref="newTitle_{{ $columnStatus }}"
                  name="title"
                  rows="2"
                  required
                  placeholder="Titre de la tâche…"
                  @keydown.enter.prevent="if ($event.target.value.trim()) $el.closest('form').submit()"
                  class="w-full px-3 pt-3 pb-1 text-sm text-gray-800 placeholder-gray-400 resize-none border-none outline-none focus:ring-0 bg-transparent"></textarea>

        {{-- Quadrant dots + action row --}}
        <div class="flex items-center gap-2 px-3 pb-2.5 pt-1">

            {{-- 4 quadrant color dots --}}
            <div class="flex items-center gap-1.5 flex-1">
                @foreach($quadrantDot as $qk => $dotClass)
                    <button type="button"
                            @click="q = '{{ $qk }}'"
                            title="{{ \App\Models\Todo::QUADRANTS[$qk]['short'] }}"
                            class="w-4 h-4 rounded-full transition-all {{ $dotClass }}"
                            :class="q === '{{ $qk }}' ? 'ring-2 ring-offset-1 {{ $quadrantRing[$qk] }} scale-110' : 'opacity-50 hover:opacity-100'">
                    </button>
                @endforeach
                {{-- Live label --}}
                <span class="text-[10px] text-gray-400 ml-1 leading-none"
                      x-text="{
                          q1: 'Faire maintenant',
                          q2: 'Planifier',
                          q3: 'Déléguer',
                          q4: 'Éliminer'
                      }[q]">
                </span>
            </div>

            {{-- Submit & cancel --}}
            <button type="submit"
                    class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-colors shadow-sm">
                Ajouter
            </button>
            <button type="button"
                    @click="adding = false; q = 'q2'"
                    class="w-7 h-7 flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </form>

</div>
