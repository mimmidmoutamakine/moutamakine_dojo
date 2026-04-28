<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentFollowUp;
use Illuminate\Http\Request;

class StudentFollowUpController extends Controller
{
    public function index(Request $request)
    {
        $typeFilter = $request->get('type');

        $openQuery = StudentFollowUp::with(['student.group', 'creator'])
            ->open()
            ->latest();

        if ($typeFilter) {
            $openQuery->where('type', $typeFilter);
        }

        $open    = $openQuery->get();
        $counts  = StudentFollowUp::open()->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');
        $resolved = StudentFollowUp::with(['student', 'creator', 'resolver'])
            ->resolved()
            ->latest()
            ->limit(30)
            ->get();

        $types = StudentFollowUp::TYPES;

        return view('follow_ups.index', compact('open', 'resolved', 'types', 'counts', 'typeFilter'));
    }

    public function store(Request $request, Student $student)
    {
        $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(StudentFollowUp::TYPES)),
            'note' => 'nullable|string|max:500',
        ]);

        StudentFollowUp::create([
            'student_id' => $student->id,
            'group_id'   => $student->group_id,
            'created_by' => auth()->id(),
            'type'       => $request->type,
            'note'       => $request->note ?: null,
        ]);

        return back()->with('success', 'Situation signalée pour '.$student->full_name.'.');
    }

    public function resolve(Request $request, StudentFollowUp $followUp)
    {
        $request->validate(['resolution_note' => 'nullable|string|max:500']);

        $followUp->update([
            'resolved_at'     => now(),
            'resolved_by'     => auth()->id(),
            'resolution_note' => $request->resolution_note ?: null,
        ]);

        return back()->with('success', 'Situation résolue.');
    }
}
