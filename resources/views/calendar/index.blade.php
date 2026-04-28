<x-layouts.app title="Calendrier">
<div class="space-y-5">

    <div class="page-header">
        <div>
            <h1 class="page-title">Calendrier</h1>
            <p class="page-subtitle">Séances, événements et vacances</p>
        </div>
        <button type="button" id="new-event-btn" class="btn-primary btn-sm">+ Événement</button>
    </div>

    {{-- Filters --}}
    <div class="flex flex-wrap gap-2 items-center">
        <select id="filter-group" class="form-select w-40">
            <option value="">Tous groupes</option>
            @foreach($groups as $g)
                <option value="{{ $g->id }}">{{ $g->code }}</option>
            @endforeach
        </select>
        <select id="filter-teacher" class="form-select w-44">
            <option value="">Tous profs</option>
            @foreach($teachers as $t)
                <option value="{{ $t->id }}">{{ $t->full_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div id="calendar" class="min-h-[600px]"></div>
        </div>
    </div>

    {{-- New Event Modal --}}
    <div id="event-modal" class="modal-backdrop hidden">
        <div class="modal-box max-w-md">
            <div class="modal-header">
                <h3 class="font-semibold">Nouvel événement</h3>
                <button type="button" id="close-modal" class="btn-ghost btn-icon">✕</button>
            </div>
            <form method="POST" action="{{ route('calendar.store') }}">
                @csrf
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label">Titre *</label>
                        <input type="text" name="title" class="form-input" required>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">Type *</label>
                            <select name="type" class="form-select" required>
                                <option value="session">Séance</option>
                                <option value="holiday">Vacances</option>
                                <option value="event">Événement</option>
                                <option value="other">Autre</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Groupe</label>
                            <select name="group_id" class="form-select">
                                <option value="">—</option>
                                @foreach($groups as $g)
                                    <option value="{{ $g->id }}">{{ $g->code }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">Début *</label>
                            <input type="datetime-local" name="starts_at" id="starts_at" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label">Fin</label>
                            <input type="datetime-local" name="ends_at" class="form-input">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" id="cancel-modal" class="btn-secondary">Annuler</button>
                    <button type="submit" class="btn-primary">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const eventsUrl = '{{ route('calendar.events') }}';
    const filterGroup = document.getElementById('filter-group');
    const filterTeacher = document.getElementById('filter-teacher');

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'fr',
        height: 650,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        events: function(info, successCallback, failureCallback) {
            fetch(eventsUrl + '?start=' + info.startStr + '&end=' + info.endStr
                + '&group_id=' + filterGroup.value
                + '&teacher_id=' + filterTeacher.value)
                .then(r => r.json())
                .then(data => successCallback(data))
                .catch(() => failureCallback());
        },
        dateClick: function(info) {
            document.getElementById('starts_at').value = info.dateStr + 'T09:00';
            document.getElementById('event-modal').classList.remove('hidden');
        }
    });

    calendar.render();

    [filterGroup, filterTeacher].forEach(el => el.addEventListener('change', () => calendar.refetchEvents()));

    document.getElementById('new-event-btn').addEventListener('click', () => document.getElementById('event-modal').classList.remove('hidden'));
    document.getElementById('close-modal').addEventListener('click', () => document.getElementById('event-modal').classList.add('hidden'));
    document.getElementById('cancel-modal').addEventListener('click', () => document.getElementById('event-modal').classList.add('hidden'));
});
</script>
</x-layouts.app>
