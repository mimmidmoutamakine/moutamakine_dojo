<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Group;
use App\Models\Lead;
use App\Models\Payment;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with(['group.teacher', 'activePayment', 'lastPayment'])
            ->withCount('requestedItems as pending_requests')
            ->withCount(['purchases as unpaid_purchases' => fn($q) => $q->whereIn('status',['unpaid','partial'])])
            ->withCount(['openFollowUps as open_follow_ups']);

        if ($request->group_id) {
            $query->where('group_id', $request->group_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } elseif (!$request->boolean('show_all')) {
            // By default hide dropped/completed students
            $query->whereNotIn('status', ['dropped', 'completed']);
        }
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('full_name', 'like', '%'.$request->search.'%')
                  ->orWhere('phone', 'like', '%'.$request->search.'%');
            });
        }

        $students = $query->orderBy('full_name')->paginate(30)->withQueryString();

        $groups = Group::orderBy('code')->get();

        $stats = [
            'active'    => Student::where('status','active')->count(),
            'paused'    => Student::where('status','paused')->count(),
            'total'     => Student::count(),
        ];

        return view('students.index', compact('students', 'groups', 'stats'));
    }

    public function create()
    {
        $groups = Group::where('status','active')->orWhere('status','intro')->orderBy('code')->get();
        $leads  = Lead::where('is_converted', false)->orderBy('full_name')->get();
        return view('students.create', compact('groups', 'leads'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'   => 'required|string|max:100',
            'phone'       => 'nullable|string|max:30',
            'whatsapp'    => 'nullable|string|max:30',
            'email'       => 'nullable|email',
            'age_range'   => 'nullable|string|max:20',
            'birth_date'  => 'nullable|date',
            'address'     => 'nullable|string',
            'group_id'    => 'required|exists:groups,id',
            'lead_id'     => 'nullable|exists:leads,id',
            'enrolled_at' => 'nullable|date',
            'notes'       => 'nullable|string',
        ]);

        $student = Student::create($data + ['status' => 'active']);

        // If converted from lead
        if ($data['lead_id'] ?? null) {
            Lead::where('id', $data['lead_id'])
                ->update(['is_converted' => true, 'student_id' => $student->id]);
        }

        \App\Models\Payment::generateForNewStudent($student->load('group'));

        return redirect()->route('students.show', $student)->with('success', 'Étudiant inscrit.');
    }

    public function show(Student $student)
    {
        $student->load([
            'group.teacher',
            'lead.campaignEntries.campaign.group',
            'payments' => fn($q) => $q->orderBy('due_date','desc')->limit(10),
            'purchases.items.stockItem',
            'attendances.session',
            'statusHistories',
            'frozenBalanceLedger',
            'requestedItems',
            'followUps.creator',
            'followUps.resolver',
        ]);

        $frozenBalance = $student->frozenBalanceLedger()->whereNotIn('type', ['use','refund'])->sum('amount_frozen')
                       - $student->frozenBalanceLedger()->whereIn('type', ['use','refund'])->sum('amount_frozen');

        $attendanceStats = [
            'present' => $student->attendances()->where('status','present')->count(),
            'absent'  => $student->attendances()->where('status','absent')->count(),
            'late'    => $student->attendances()->where('status','late')->count(),
            'total'   => $student->attendances()->count(),
        ];

        return view('students.show', compact('student', 'frozenBalance', 'attendanceStats'));
    }

    public function edit(Student $student)
    {
        $groups = Group::orderBy('code')->get();
        return view('students.edit', compact('student', 'groups'));
    }

    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'full_name'   => 'required|string|max:100',
            'phone'       => 'nullable|string|max:30',
            'whatsapp'    => 'nullable|string|max:30',
            'email'       => 'nullable|email',
            'age_range'   => 'nullable|string|max:20',
            'birth_date'  => 'nullable|date',
            'address'     => 'nullable|string',
            'group_id'    => 'required|exists:groups,id',
            'notes'       => 'nullable|string',
        ]);

        $student->update($data);
        return back()->with('success', 'Étudiant mis à jour.');
    }

    public function destroy(Student $student)
    {
        $student->delete();
        return redirect()->route('students.index')->with('success', 'Étudiant supprimé.');
    }

    public function transfer(Request $request, Student $student)
    {
        $request->validate([
            'group_id' => 'required|exists:groups,id|different:' . $student->group_id,
            'note'     => 'nullable|string|max:255',
        ]);

        $oldGroup = $student->group;
        $newGroup = Group::findOrFail($request->group_id);

        // Move the student
        $student->update(['group_id' => $newGroup->id]);

        // Reassign pending/overdue payments to the new group (keep original amount_due)
        $student->payments()
            ->whereIn('status', ['pending', 'overdue', 'partial'])
            ->update(['group_id' => $newGroup->id]);

        // Log the transfer in status history
        $note = 'Transféré de ' . ($oldGroup->code ?? '—') . ' → ' . $newGroup->code;
        if ($request->filled('note')) {
            $note .= ' · ' . $request->note;
        }
        $student->statusHistories()->create([
            'from_status' => $student->status,
            'to_status'   => $student->status,
            'note'        => $note,
        ]);

        return back()->with('success', "Étudiant transféré vers {$newGroup->code}.");
    }

    public function updateStatus(Request $request, Student $student)
    {
        $request->validate([
            'status' => 'required|in:active,paused,completed,dropped,pending',
            'note'   => 'nullable|string',
        ]);

        $student->changeStatus($request->status, $request->note);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Statut mis à jour.');
    }

    public function ajaxStatus(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id', 'status' => 'required']);
        $student = Student::findOrFail($request->student_id);
        $student->changeStatus($request->status);
        return response()->json(['ok' => true]);
    }

    public function timeline(Student $student)
    {
        $student->load(['statusHistories', 'payments', 'purchases.items', 'attendances.session']);
        return view('students.timeline', compact('student'));
    }
}
