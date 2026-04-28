<x-layouts.app title="Horaire — {{ $group->code }}">
<div x-data="scheduleBuilder(@js($group->schedule ?? []), @js($classrooms->values()))"
     @mousemove.window="onMouseMove($event)"
     @mouseup.window="stopDrag()"
     :class="{ 'select-none': dragging || resizing }"
     class="space-y-4 pb-10">

    {{-- ── Header ── --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">
                @if($group->type === 'language')
                    {!! \App\Models\Group::langFlag($group->language ?? '') !!}
                @else 💻 @endif
                Horaire — {{ $group->code }}
            </h1>
            <p class="page-subtitle">Définissez les créneaux hebdomadaires récurrents du groupe</p>
        </div>
        <a href="{{ route('groups.show', $group) }}" class="btn-secondary btn-sm">← Retour</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    {{-- ── How-to banner ── --}}
    <div class="flex items-start gap-3 bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 text-sm text-blue-800">
        <span class="text-xl leading-none mt-0.5">💡</span>
        <ul class="space-y-0.5 list-none">
            <li><strong>Cliquer</strong> sur une case vide → créer une séance (90 min par défaut)</li>
            <li><strong>Glisser</strong> un bloc → changer l'heure ou le jour</li>
            <li><strong>Glisser le bord inférieur</strong> → ajuster la durée</li>
            <li><strong>✕</strong> → supprimer le créneau</li>
        </ul>
    </div>

    {{-- ── Toolbar ── --}}
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div class="text-sm text-gray-600 flex items-center gap-3">
            <span>
                <strong x-text="slots.length"></strong> créneau<span x-show="slots.length !== 1">x</span>
            </span>
            <template x-if="slots.length > 0">
                <span class="text-gray-400">·
                    <strong class="text-gray-700" x-text="totalHoursLabel"></strong> / semaine
                </span>
            </template>
        </div>
        <div class="flex gap-2">
            <button type="button" @click="slots = []"
                    x-show="slots.length > 0"
                    class="btn-secondary btn-sm text-red-500 hover:bg-red-50">
                Tout effacer
            </button>
            <button type="button" @click="saveSchedule()"
                    class="btn-primary btn-sm">
                💾 Enregistrer l'horaire
            </button>
        </div>
    </div>

    {{-- ── THE GRID ── --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">

        {{-- Day header row --}}
        <div class="grid border-b border-gray-200 bg-gray-50 sticky top-0 z-20"
             style="grid-template-columns: 52px repeat(7, 1fr);">
            <div class="h-10 border-r border-gray-200"></div>
            @php $dayNames = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche']; @endphp
            @foreach($dayNames as $i => $lbl)
                <div class="h-10 flex items-center justify-center text-xs font-semibold text-gray-700
                            {{ $i < 6 ? 'border-r border-gray-200' : '' }}">
                    {{ $lbl }}
                </div>
            @endforeach
        </div>

        {{-- Scrollable time grid --}}
        <div class="overflow-y-auto" style="max-height: 64vh;">
            <div class="grid" style="grid-template-columns: 52px repeat(7, 1fr);">

                {{-- Time labels column --}}
                <div class="border-r border-gray-200 bg-white z-10">
                    <template x-for="row in rowRange" :key="row">
                        <div :style="`height:${CELL_PX}px`" class="relative">
                            <span x-show="row % 2 === 0"
                                  class="absolute -top-2.5 right-2 text-[10px] font-medium text-gray-400 leading-none"
                                  x-text="rowToTime(row)"></span>
                        </div>
                    </template>
                </div>

                {{-- Day columns --}}
                <template x-for="(day, di) in DAYS" :key="day">
                    <div class="relative border-r border-gray-200 last:border-r-0"
                         :style="`height:${TOTAL_ROWS * CELL_PX}px`"
                         @mouseenter="onDayEnter(day)"
                         @click="handleDayClick(day, $event)">

                        {{-- Grid row backgrounds & lines --}}
                        <template x-for="row in rowRange" :key="row">
                            <div class="absolute w-full pointer-events-none"
                                 :style="`top:${row * CELL_PX}px;height:${CELL_PX}px;`"
                                 :class="row % 2 === 0
                                    ? 'border-t border-gray-100'
                                    : 'border-t border-dashed border-gray-100 bg-gray-50/40'">
                            </div>
                        </template>

                        {{-- Hour marker (full hour = slightly darker line) --}}
                        <template x-for="row in rowRange" :key="'h'+row">
                            <template x-if="row % 2 === 0 && row > 0">
                                <div class="absolute w-full pointer-events-none border-t border-gray-200"
                                     :style="`top:${row * CELL_PX}px;`"></div>
                            </template>
                        </template>

                        {{-- Session blocks --}}
                        <template x-for="slot in slotsForDay(day)" :key="slot.id">
                            <div class="absolute left-1 right-1 rounded-lg z-10 flex flex-col overflow-hidden transition-shadow"
                                 :style="blockStyle(slot)"
                                 :class="dragging && dragging.id === slot.id
                                     ? 'shadow-xl ring-2 ring-white ring-offset-1 ring-offset-blue-400 cursor-grabbing'
                                     : 'shadow-md hover:shadow-lg'"
                                 @click.stop>

                                {{-- Drag area --}}
                                <div class="flex-1 px-2 pt-1.5 pb-1 cursor-grab active:cursor-grabbing flex flex-col min-h-0"
                                     :style="`background: linear-gradient(160deg, ${slotColor(slot)}, ${slotColorDark(slot)})`"
                                     @mousedown.stop.prevent="startDrag(slot.id, $event)">

                                    <div class="flex items-start justify-between gap-1">
                                        <div class="min-w-0">
                                            <p class="text-white text-[11px] font-bold leading-tight tabular-nums"
                                               x-text="slot.time + ' – ' + slot.endTime"></p>
                                            <p class="text-white/70 text-[10px] leading-tight mt-0.5"
                                               x-text="durationLabel(slot)"></p>
                                        </div>
                                        <button type="button" @click.stop="removeSlot(slot.id)"
                                                class="text-white/50 hover:text-white text-sm leading-none flex-shrink-0 w-4 h-4 flex items-center justify-center rounded hover:bg-white/20 transition-colors">
                                            ✕
                                        </button>
                                    </div>

                                    {{-- Classroom selector (visible if block is tall enough) --}}
                                    <div class="px-1 pb-1" @mousedown.stop @click.stop
                                         x-show="blockHeightPx(slot) >= 64">
                                        <select @change="slot.classroom_id = $event.target.value"
                                                class="w-full text-[10px] rounded px-1 py-0.5 bg-white/20 text-white border border-white/30 focus:outline-none focus:bg-white/30 cursor-pointer">
                                            <option value="" :selected="!slot.classroom_id" class="text-gray-800 bg-white">— Salle —</option>
                                            <template x-for="cls in classrooms" :key="cls.id">
                                                <option :value="String(cls.id)"
                                                        :selected="String(slot.classroom_id) === String(cls.id)"
                                                        x-text="cls.name + ' (' + cls.capacity + ')'"
                                                        class="text-gray-800 bg-white"></option>
                                            </template>
                                        </select>
                                    </div>

                                    {{-- Grip indicator --}}
                                    <div class="mt-auto flex justify-center gap-0.5 pb-1 opacity-30">
                                        <div class="w-0.5 h-2.5 rounded-full bg-white"></div>
                                        <div class="w-0.5 h-2.5 rounded-full bg-white"></div>
                                        <div class="w-0.5 h-2.5 rounded-full bg-white"></div>
                                    </div>
                                </div>

                                {{-- Resize handle --}}
                                <div class="h-2.5 flex-shrink-0 flex items-center justify-center cursor-s-resize"
                                     :style="`background-color: ${slotColorDark(slot)}cc`"
                                     @mousedown.stop.prevent="startResize(slot.id, $event)">
                                    <div class="w-6 h-0.5 rounded-full bg-white/60"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ── Slot summary chips ── --}}
    <div x-show="slots.length > 0">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Récapitulatif</p>
        <div class="flex flex-wrap gap-2">
            <template x-for="slot in sortedSlots" :key="slot.id">
                <div class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium border"
                     :style="`background:${slotColor(slot)}18; border-color:${slotColor(slot)}44; color:${slotColorDark(slot)}`">
                    <span class="font-bold" x-text="dayLabel(slot.day)"></span>
                    <span class="tabular-nums" x-text="slot.time + ' → ' + slot.endTime"></span>
                    <span class="opacity-70" x-text="'(' + durationLabel(slot) + ')'"></span>
                    <span x-show="slot.classroom_id" class="font-semibold opacity-80"
                          x-text="'· ' + (classrooms.find(c => c.id == slot.classroom_id)?.name || '')"></span>
                    <button @click="removeSlot(slot.id)"
                            class="opacity-50 hover:opacity-100 transition-opacity">✕</button>
                </div>
            </template>
        </div>
    </div>

    <template x-if="slots.length === 0">
        <div class="text-center py-6 text-gray-400 text-sm border-2 border-dashed border-gray-200 rounded-xl">
            Cliquez sur le planning ci-dessus pour ajouter des créneaux
        </div>
    </template>

    {{-- Hidden form (submitted via JS) --}}
    <form id="schedule-save-form" method="POST" action="{{ route('groups.updateSchedule', $group) }}">
        @csrf @method('PATCH')
        <div id="schedule-inputs"></div>
    </form>

</div>

<script>
function scheduleBuilder(initial, classrooms) {

    const CELL_PX    = 44;
    const START_H    = 7;
    const END_H      = 22;
    const END_M      = 30;
    const TOTAL_ROWS = (END_H - START_H) * 2 + (END_M >= 30 ? 1 : 0);

    const DAYS = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    const DAY_LABELS = { Mon:'Lundi', Tue:'Mardi', Wed:'Mercredi', Thu:'Jeudi', Fri:'Vendredi', Sat:'Samedi', Sun:'Dimanche' };
    const DAY_ORDER  = { Mon:0, Tue:1, Wed:2, Thu:3, Fri:4, Sat:5, Sun:6 };

    // Colors per day (rotate through palette)
    const COLORS = [
        ['#3b82f6','#1d4ed8'], // Mon - blue
        ['#8b5cf6','#6d28d9'], // Tue - purple
        ['#10b981','#047857'], // Wed - green
        ['#f59e0b','#b45309'], // Thu - amber
        ['#ef4444','#b91c1c'], // Fri - red
        ['#06b6d4','#0e7490'], // Sat - cyan
        ['#64748b','#334155'], // Sun - slate
    ];

    function timeToRow(time) {
        if (!time) return 0;
        const [h, m] = time.split(':').map(Number);
        return (h - START_H) * 2 + (m >= 30 ? 1 : 0);
    }

    function rowToTime(row) {
        row = Math.max(0, Math.min(TOTAL_ROWS, row));
        const mins = START_H * 60 + row * 30;
        const h = Math.floor(mins / 60);
        const m = mins % 60;
        return `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}`;
    }

    return {
        DAYS,
        TOTAL_ROWS,
        CELL_PX,
        rowRange: Array.from({ length: TOTAL_ROWS }, (_, i) => i),
        classrooms: classrooms || [],

        slots: (initial || []).map((s, i) => ({
            id:           i,
            day:          s.day,
            time:         s.time,
            endTime:      s.endTime || rowToTime(timeToRow(s.time) + 3),
            classroom_id: s.classroom_id ? String(s.classroom_id) : '',
        })),
        nextId:   (initial || []).length,
        dragging: null,
        resizing: null,
        lastY:    0,

        // ── Helpers ──────────────────────────────────────────
        rowToTime(row) { return rowToTime(row); },
        timeToRow(time) { return timeToRow(time); },

        dayLabel(day)     { return DAY_LABELS[day] || day; },
        dayColor(day)     { return COLORS[DAY_ORDER[day] ?? 0][0]; },
        dayColorDark(day) { return COLORS[DAY_ORDER[day] ?? 0][1]; },
        slotColor(slot)     { return this.dayColor(slot.day); },
        slotColorDark(slot) { return this.dayColorDark(slot.day); },

        durationLabel(slot) {
            const mins = (timeToRow(slot.endTime) - timeToRow(slot.time)) * 30;
            if (mins <= 0) return '';
            const h = Math.floor(mins / 60);
            const m = mins % 60;
            return h > 0 ? (m > 0 ? `${h}h${m}min` : `${h}h`) : `${m}min`;
        },

        blockStyle(slot) {
            const startRow = timeToRow(slot.time);
            const endRow   = timeToRow(slot.endTime);
            const span     = Math.max(1, endRow - startRow);
            return `top:${startRow * CELL_PX}px;height:${span * CELL_PX - 2}px;`;
        },

        blockHeightPx(slot) {
            const span = Math.max(1, timeToRow(slot.endTime) - timeToRow(slot.time));
            return span * CELL_PX - 2;
        },

        slotsForDay(day) {
            return this.slots.filter(s => s.day === day);
        },

        get sortedSlots() {
            return [...this.slots].sort((a, b) =>
                (DAY_ORDER[a.day] ?? 0) - (DAY_ORDER[b.day] ?? 0) ||
                a.time.localeCompare(b.time)
            );
        },

        get totalHoursLabel() {
            const totalMins = this.slots.reduce((sum, s) => {
                return sum + Math.max(0, timeToRow(s.endTime) - timeToRow(s.time)) * 30;
            }, 0);
            const h = Math.floor(totalMins / 60);
            const m = totalMins % 60;
            return m > 0 ? `${h}h${m}min` : `${h}h`;
        },

        // ── Grid interaction ─────────────────────────────────
        handleDayClick(day, event) {
            if (this.dragging || this.resizing) return;
            const rect = event.currentTarget.getBoundingClientRect();
            const row  = Math.floor((event.clientY - rect.top) / CELL_PX);
            // Don't create on occupied cells
            const occupied = this.slots.some(s =>
                s.day === day &&
                timeToRow(s.time) <= row &&
                timeToRow(s.endTime) > row
            );
            if (occupied) return;
            const endRow = Math.min(row + 3, TOTAL_ROWS);
            this.slots.push({
                id:           this.nextId++,
                day,
                time:         rowToTime(row),
                endTime:      rowToTime(endRow),
                classroom_id: '',
            });
        },

        removeSlot(id) {
            this.slots = this.slots.filter(s => s.id !== id);
        },

        // ── Drag ─────────────────────────────────────────────
        startDrag(id, event) {
            const slot = this.slots.find(s => s.id === id);
            if (!slot) return;
            this.dragging = {
                id,
                startY:        event.clientY,
                origStartRow:  timeToRow(slot.time),
                origEndRow:    timeToRow(slot.endTime),
            };
            this.lastY = event.clientY;
        },

        startResize(id, event) {
            const slot = this.slots.find(s => s.id === id);
            if (!slot) return;
            this.resizing = {
                id,
                startY:     event.clientY,
                origEndRow: timeToRow(slot.endTime),
            };
            this.lastY = event.clientY;
        },

        onDayEnter(day) {
            if (!this.dragging) return;
            const slot = this.slots.find(s => s.id === this.dragging.id);
            if (!slot || slot.day === day) return;
            slot.day = day;
            // Reset Y anchor to current mouse position so time doesn't jump
            this.dragging.origStartRow = timeToRow(slot.time);
            this.dragging.origEndRow   = timeToRow(slot.endTime);
            this.dragging.startY       = this.lastY;
        },

        onMouseMove(event) {
            this.lastY = event.clientY;

            if (this.dragging) {
                const dy       = event.clientY - this.dragging.startY;
                const rowDelta = Math.round(dy / CELL_PX);
                const slot     = this.slots.find(s => s.id === this.dragging.id);
                if (!slot) return;
                const duration    = this.dragging.origEndRow - this.dragging.origStartRow;
                const newStart    = Math.max(0, Math.min(TOTAL_ROWS - duration, this.dragging.origStartRow + rowDelta));
                slot.time    = rowToTime(newStart);
                slot.endTime = rowToTime(newStart + duration);
            }

            if (this.resizing) {
                const dy       = event.clientY - this.resizing.startY;
                const rowDelta = Math.round(dy / CELL_PX);
                const slot     = this.slots.find(s => s.id === this.resizing.id);
                if (!slot) return;
                const startRow = timeToRow(slot.time);
                const newEnd   = Math.max(startRow + 1, Math.min(TOTAL_ROWS, this.resizing.origEndRow + rowDelta));
                slot.endTime = rowToTime(newEnd);
            }
        },

        stopDrag() {
            this.dragging = null;
            this.resizing = null;
        },

        // ── Save ─────────────────────────────────────────────
        saveSchedule() {
            const container = document.getElementById('schedule-inputs');
            container.innerHTML = '';
            this.sortedSlots.forEach((slot, i) => {
                const fields = [
                    ['day',          slot.day],
                    ['time',         slot.time],
                    ['endTime',      slot.endTime],
                    ['classroom_id', slot.classroom_id || ''],
                ];
                fields.forEach(([field, val]) => {
                    const inp = document.createElement('input');
                    inp.type  = 'hidden';
                    inp.name  = `schedule[${i}][${field}]`;
                    inp.value = val;
                    container.appendChild(inp);
                });
            });
            document.getElementById('schedule-save-form').submit();
        },
    };
}
</script>
</x-layouts.app>
