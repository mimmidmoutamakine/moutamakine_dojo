@php
    $isDone = $todo->status === 'done';
@endphp

<div class="group relative rounded-xl border border-gray-100 border-l-4 shadow-sm hover:shadow-md transition-all cursor-grab active:cursor-grabbing select-none"
     draggable="true"
     data-todo-id="{{ $todo->id }}"
     data-status="{{ $todo->status }}"
     ondragstart="window.__dragging = {{ $todo->id }}; window.__draggingStatus = '{{ $todo->status }}'; this.classList.add('opacity-40','scale-[1.02]')"
     ondragend="this.classList.remove('opacity-40','scale-[1.02]'); window.__dragging = null; window.__draggingStatus = null; window.__dragOverCard = null"
     ondragover="event.preventDefault(); window.__dragOverCard = {{ $todo->id }}"
     x-data="{
         showEdit:    false,
         showNotes:   false,
         showQPicker: false,
         quadrant:    '{{ $todo->quadrant }}',
         qLabels:  { q1:'Faire maintenant', q2:'Planifier', q3:'Déléguer', q4:'Éliminer' },
         qBorder:  { q1:'border-l-red-500', q2:'border-l-blue-500', q3:'border-l-amber-500', q4:'border-l-gray-300' },
         qBg:      { q1:'bg-red-50', q2:'bg-blue-50', q3:'bg-amber-50', q4:'bg-gray-50' },
     }"
     :class="[qBorder[quadrant], qBg[quadrant]]"
     @click.outside="showQPicker = false">

    <div class="p-3">

        {{-- Title row --}}
        <div class="flex items-start gap-2">
            <p class="flex-1 text-sm font-medium leading-snug {{ $isDone ? 'line-through text-gray-400' : 'text-gray-800' }}">
                {{ $todo->title }}
            </p>
            {{-- Edit / delete (appear on hover) --}}
            <div class="flex gap-0.5 flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity">
                <button type="button" @click.stop="showEdit = !showEdit"
                        class="w-6 h-6 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                    </svg>
                </button>
                <form method="POST" action="{{ route('todos.destroy', $todo) }}">
                    @csrf @method('DELETE')
                    <button type="submit" onclick="return confirm('Supprimer ?')"
                            class="w-6 h-6 flex items-center justify-center rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>

        {{-- Meta row --}}
        <div class="flex items-center gap-1.5 mt-2 flex-wrap">

            {{-- ── Quadrant badge (clickable picker) ── --}}
            <div class="relative" @click.outside="showQPicker = false">
                <button type="button"
                        @click.stop="showQPicker = !showQPicker"
                        class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded-full border transition-colors cursor-pointer"
                        :class="{
                            'bg-red-100 text-red-700 border-red-200':      quadrant === \'q1\',
                            'bg-blue-100 text-blue-700 border-blue-200':    quadrant === \'q2\',
                            'bg-amber-100 text-amber-700 border-amber-200': quadrant === \'q3\',
                            'bg-gray-100 text-gray-600 border-gray-200':    quadrant === \'q4\',
                        }">
                    <span x-text="qLabels[quadrant]"></span>
                    <svg class="w-2.5 h-2.5 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                {{-- Picker popover --}}
                <div x-show="showQPicker" x-transition
                     class="absolute bottom-full left-0 mb-2 bg-white rounded-2xl shadow-xl border border-gray-100 p-3 z-30 flex gap-3">
                    {{-- q1 --}}
                    <button type="button"
                            @click.stop="quadrant='q1'; showQPicker=false; patchTodo({{ $todo->id }}, {quadrant:'q1'})"
                            class="flex flex-col items-center gap-1.5 group/q">
                        <span class="w-7 h-7 rounded-full bg-red-500 transition-transform group-hover/q:scale-110 ring-offset-2"
                              :class="quadrant==='q1' ? 'ring-2 ring-red-500 scale-110' : ''"></span>
                        <span class="text-[9px] text-gray-500 font-medium whitespace-nowrap">Faire maintenant</span>
                    </button>
                    {{-- q2 --}}
                    <button type="button"
                            @click.stop="quadrant='q2'; showQPicker=false; patchTodo({{ $todo->id }}, {quadrant:'q2'})"
                            class="flex flex-col items-center gap-1.5 group/q">
                        <span class="w-7 h-7 rounded-full bg-blue-500 transition-transform group-hover/q:scale-110 ring-offset-2"
                              :class="quadrant==='q2' ? 'ring-2 ring-blue-500 scale-110' : ''"></span>
                        <span class="text-[9px] text-gray-500 font-medium whitespace-nowrap">Planifier</span>
                    </button>
                    {{-- q3 --}}
                    <button type="button"
                            @click.stop="quadrant='q3'; showQPicker=false; patchTodo({{ $todo->id }}, {quadrant:'q3'})"
                            class="flex flex-col items-center gap-1.5 group/q">
                        <span class="w-7 h-7 rounded-full bg-amber-500 transition-transform group-hover/q:scale-110 ring-offset-2"
                              :class="quadrant==='q3' ? 'ring-2 ring-amber-500 scale-110' : ''"></span>
                        <span class="text-[9px] text-gray-500 font-medium whitespace-nowrap">Déléguer</span>
                    </button>
                    {{-- q4 --}}
                    <button type="button"
                            @click.stop="quadrant='q4'; showQPicker=false; patchTodo({{ $todo->id }}, {quadrant:'q4'})"
                            class="flex flex-col items-center gap-1.5 group/q">
                        <span class="w-7 h-7 rounded-full bg-gray-400 transition-transform group-hover/q:scale-110 ring-offset-2"
                              :class="quadrant==='q4' ? 'ring-2 ring-gray-400 scale-110' : ''"></span>
                        <span class="text-[9px] text-gray-500 font-medium whitespace-nowrap">Éliminer</span>
                    </button>
                </div>
            </div>

            {{-- Due date --}}
            @if($todo->due_date)
                <span class="inline-flex items-center gap-0.5 text-[10px] font-medium px-1.5 py-0.5 rounded-full
                    {{ $todo->is_overdue ? 'bg-red-100 text-red-600' : ($todo->is_due_today ? 'bg-amber-100 text-amber-600' : 'bg-gray-100 text-gray-500') }}">
                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    {{ $todo->is_overdue ? 'En retard' : ($todo->is_due_today ? 'Aujourd\'hui' : $todo->due_date->format('d/m')) }}
                </span>
            @endif

            {{-- Notes toggle --}}
            @if($todo->notes)
                <button type="button" @click.stop="showNotes = !showNotes"
                        class="text-[10px] font-medium text-gray-400 hover:text-indigo-600 transition-colors">
                    <svg class="w-3 h-3 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </button>
            @endif
        </div>

        {{-- Notes body --}}
        @if($todo->notes)
            <div x-show="showNotes" x-transition class="mt-1.5 text-xs text-gray-500 bg-gray-50 rounded-lg px-2.5 py-1.5 leading-snug">
                {{ $todo->notes }}
            </div>
        @endif

        {{-- Inline edit form --}}
        <div x-show="showEdit" x-transition class="mt-3 pt-3 border-t border-gray-100">
            <form method="POST" action="{{ route('todos.update', $todo) }}" class="space-y-2">
                @csrf @method('PATCH')
                <input type="text" name="title" value="{{ $todo->title }}"
                       class="form-input w-full text-sm py-1.5" required>
                <div class="flex gap-2">
                    <input type="date" name="due_date" value="{{ $todo->due_date?->format('Y-m-d') }}"
                           class="form-input flex-1 text-xs py-1.5">
                    <select name="quadrant" class="form-select flex-1 text-xs py-1.5">
                        @foreach(\App\Models\Todo::QUADRANTS as $qk => $qv)
                            <option value="{{ $qk }}" @selected($todo->quadrant === $qk)>{{ $qv['short'] }}</option>
                        @endforeach
                    </select>
                </div>
                <textarea name="notes" rows="2" class="form-input w-full text-xs resize-none py-1.5"
                          placeholder="Notes…">{{ $todo->notes }}</textarea>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary btn-sm flex-1 justify-center text-xs py-1.5">Sauver</button>
                    <button type="button" @click="showEdit = false" class="btn-secondary btn-sm px-3 text-xs py-1.5">✕</button>
                </div>
            </form>
        </div>
    </div>


</div>
