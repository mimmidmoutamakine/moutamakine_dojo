<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Group;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Carbon\Carbon;

class CalendarController extends Controller
{
    public function index()
    {
        $groups   = Group::orderBy('code')->get();
        $teachers = Teacher::active()->orderBy('full_name')->get();
        return view('calendar.index', compact('groups', 'teachers'));
    }

    /** API endpoint for calendar events (JSON) */
    public function events(Request $request)
    {
        $from = $request->start ? Carbon::parse($request->start) : Carbon::now()->startOfMonth();
        $to   = $request->end   ? Carbon::parse($request->end)   : Carbon::now()->endOfMonth();

        $query = CalendarEvent::with('group')
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<=', $to);

        if ($request->group_id) $query->where('group_id', $request->group_id);
        if ($request->teacher_id) $query->where('teacher_id', $request->teacher_id);

        $events = $query->get()->map(function($e) {
            return [
                'id'         => $e->id,
                'title'      => $e->title,
                'start'      => $e->starts_at->toIso8601String(),
                'end'        => $e->ends_at?->toIso8601String(),
                'allDay'     => $e->all_day,
                'color'      => $e->color,
                'description'=> $e->description,
                'type'       => $e->type,
                'group'      => $e->group?->code,
            ];
        });

        return response()->json($events);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'      => 'required|string|max:150',
            'description'=> 'nullable|string',
            'type'       => 'required|string|max:30',
            'starts_at'  => 'required|date',
            'ends_at'    => 'nullable|date',
            'all_day'    => 'boolean',
            'group_id'   => 'nullable|exists:groups,id',
            'teacher_id' => 'nullable|exists:teachers,id',
        ]);

        $data['color']      = CalendarEvent::typeColor($data['type']);
        $data['created_by'] = auth()->id();

        CalendarEvent::create($data);
        return back()->with('success', 'Événement ajouté.');
    }

    public function destroy(CalendarEvent $event)
    {
        $event->delete();
        return back()->with('success', 'Événement supprimé.');
    }
}
