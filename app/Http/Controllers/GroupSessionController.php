<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\GroupSession;
use App\Models\Group;
use App\Models\CalendarEvent;
use Illuminate\Http\Request;

class GroupSessionController extends Controller
{
    public function create(Request $request)
    {
        $group      = Group::findOrFail($request->group_id);
        $classrooms = Classroom::active()->orderBy('name')->get();
        return view('sessions.create', compact('group', 'classrooms'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_id'     => 'required|exists:groups,id',
            'type'         => 'required|in:intro,regular,compensation,makeup',
            'scheduled_at' => 'required|date',
            'duration_min' => 'integer|min:30',
            'topic'        => 'nullable|string',
            'notes'        => 'nullable|string',
            'classroom_id' => 'nullable|exists:classrooms,id',
        ]);

        $session = GroupSession::create($data + ['status' => 'scheduled']);

        // Auto-create calendar event
        $group = Group::find($data['group_id']);
        CalendarEvent::create([
            'title'            => $group->code.' — '.ucfirst($data['type']),
            'type'             => $data['type'] === 'intro' ? 'intro_session' : 'session',
            'color'            => CalendarEvent::typeColor($data['type'] === 'intro' ? 'intro_session' : 'session'),
            'starts_at'        => $data['scheduled_at'],
            'ends_at'          => \Carbon\Carbon::parse($data['scheduled_at'])->addMinutes((int)($data['duration_min'] ?? 90)),
            'group_id'         => $data['group_id'],
            'group_session_id' => $session->id,
            'created_by'       => auth()->id(),
        ]);

        return redirect()->route('groups.sessions', $session->group_id)
                         ->with('success', 'Séance planifiée.');
    }

    public function edit(GroupSession $session)
    {
        $classrooms = Classroom::active()->orderBy('name')->get();
        return view('sessions.edit', compact('session', 'classrooms'));
    }

    public function update(Request $request, GroupSession $session)
    {
        $data = $request->validate([
            'scheduled_at' => 'required|date',
            'type'         => 'required|in:intro,regular,compensation,makeup',
            'status'       => 'required|in:scheduled,conducted,cancelled,skipped',
            'topic'        => 'nullable|string',
            'notes'        => 'nullable|string',
            'classroom_id' => 'nullable|exists:classrooms,id',
        ]);

        $session->update($data);

        // Sync calendar event time if it exists
        if ($session->calendarEvent) {
            $session->calendarEvent->update([
                'starts_at' => $data['scheduled_at'],
                'ends_at'   => \Carbon\Carbon::parse($data['scheduled_at'])->addMinutes((int)($session->duration_min ?? 90)),
            ]);
        }

        return back()->with('success', 'Séance mise à jour.');
    }

    /** Quick classroom assignment (AJAX-friendly) */
    public function updateClassroom(Request $request, GroupSession $session)
    {
        $request->validate(['classroom_id' => 'nullable|exists:classrooms,id']);
        $session->update(['classroom_id' => $request->classroom_id ?: null]);
        return response()->json(['ok' => true, 'classroom_id' => $session->classroom_id]);
    }

    /** Reschedule: change scheduled_at (and optionally classroom) and sync calendar event */
    public function reschedule(Request $request, GroupSession $session)
    {
        $request->validate([
            'scheduled_at' => 'required|date',
            'classroom_id' => 'nullable|exists:classrooms,id',
        ]);
        $session->update(array_filter([
            'scheduled_at' => $request->scheduled_at,
            'classroom_id' => $request->classroom_id ?: null,
            'status'       => $session->status === 'skipped' ? 'scheduled' : $session->status,
        ], fn($v) => $v !== null));

        if ($session->calendarEvent) {
            $session->calendarEvent->update([
                'starts_at' => $request->scheduled_at,
                'ends_at'   => \Carbon\Carbon::parse($request->scheduled_at)->addMinutes((int)($session->duration_min ?? 90)),
            ]);
        }

        return back()->with('success', 'Séance reprogrammée.');
    }

    public function destroy(GroupSession $session)
    {
        $groupId = $session->group_id;
        $session->calendarEvent?->delete();
        $session->delete();
        return redirect()->route('groups.sessions', $groupId)->with('success', 'Séance supprimée.');
    }

    /** Mark session as conducted */
    public function conduct(GroupSession $session)
    {
        $session->update([
            'status'       => 'conducted',
            'conducted_at' => now(),
        ]);

        return back()->with('success', 'Séance marquée comme effectuée.');
    }

    /** Mark session as skipped (needs makeup) */
    public function skip(GroupSession $session)
    {
        $session->update(['status' => 'skipped']);
        return back()->with('success', 'Séance marquée comme sautée — un rattrapage est à planifier.');
    }
}
