<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\TeacherGroupCompensation;
use App\Models\TeacherSalaryExclusion;
use App\Models\TeacherPayment;
use App\Models\Group;
use App\Models\Payment;
use App\Services\SalaryCalculator;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TeacherController extends Controller
{
    public function index()
    {
        $teachers = Teacher::withCount(['groups as active_groups' => fn($q) => $q->where('status','active')])
            ->orderBy('full_name')->get();

        return view('teachers.index', compact('teachers'));
    }

    public function create()
    {
        return view('teachers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'     => 'required|string|max:100',
            'phone'         => 'nullable|string|max:30',
            'email'         => 'nullable|email',
            'specialty'     => 'nullable|string',
            'payment_method'=> 'in:cash,bank,mobile',
            'salary_model'  => 'in:fixed,percentage',
            'rib'           => 'nullable|string|max:50',
            'notes'         => 'nullable|string',
        ]);

        $teacher = Teacher::create($data);
        return redirect()->route('teachers.show', $teacher)->with('success', 'Professeur ajouté.');
    }

    public function show(Teacher $teacher)
    {
        $teacher->load([
            'groups' => fn($q) => $q->where('status','active'),
            'groupCompensations.group',
            'payments' => fn($q) => $q->latest('paid_at')->limit(12),
            'attendances.session.group',
        ]);

        $groups    = $teacher->groups()->with('activeStudents')->get();
        $salaryDue = SalaryCalculator::forMonth($teacher, now());

        return view('teachers.show', compact('teacher', 'groups', 'salaryDue'));
    }

    public function edit(Teacher $teacher)
    {
        return view('teachers.edit', compact('teacher'));
    }

    public function update(Request $request, Teacher $teacher)
    {
        $data = $request->validate([
            'full_name'     => 'required|string|max:100',
            'phone'         => 'nullable|string|max:30',
            'email'         => 'nullable|email',
            'specialty'     => 'nullable|string',
            'payment_method'=> 'in:cash,bank,mobile',
            'salary_model'  => 'in:fixed,percentage',
            'rib'           => 'nullable|string|max:50',
            'notes'         => 'nullable|string',
            'is_active'     => 'boolean',
        ]);

        $teacher->update($data);
        return back()->with('success', 'Professeur mis à jour.');
    }

    public function destroy(Teacher $teacher)
    {
        $teacher->delete();
        return redirect()->route('teachers.index')->with('success', 'Professeur supprimé.');
    }

    public function salaryDashboard(Teacher $teacher)
    {
        $now          = Carbon::now();
        $activeGroups = $teacher->groups()->where('status', 'active')->get();
        $groupIds     = $activeGroups->pluck('id');

        $teacherPayments = TeacherPayment::where('teacher_id', $teacher->id)
            ->with('group')->latest('paid_at')->paginate(20);

        $totalPaid      = TeacherPayment::where('teacher_id', $teacher->id)->sum('amount');
        $monthlyHistory = SalaryCalculator::monthlyHistory($teacher, 6);
        $currentMonth   = SalaryCalculator::forMonth($teacher, $now);

        $compensations = $teacher->groupCompensations()
            ->whereIn('group_id', $groupIds)->get()->keyBy('group_id');

        // Enrolled students (active + paused) per group, active first then paused
        $enrolledStudents = \App\Models\Student::whereIn('group_id', $groupIds)
            ->whereIn('status', ['active', 'paused'])
            ->orderByRaw("CASE WHEN status='active' THEN 0 ELSE 1 END")
            ->orderBy('full_name')
            ->get()
            ->groupBy('group_id');

        // Current-month payment status per student (keyed by student_id)
        // Looks at the latest payment record for this month per student
        $studentIds = $enrolledStudents->flatten()->pluck('id');
        $monthPayments = Payment::whereIn('student_id', $studentIds)
            ->whereYear('period_start', $now->year)
            ->whereMonth('period_start', $now->month)
            ->get()
            ->keyBy('student_id');

        // Exclusions for this teacher, keyed by student_id per group
        $exclusions = TeacherSalaryExclusion::where('teacher_id', $teacher->id)
            ->whereIn('group_id', $groupIds)
            ->get()
            ->groupBy('group_id')
            ->map(fn($rows) => $rows->keyBy('student_id'));

        return view('teachers.salary', compact(
            'teacher', 'activeGroups', 'compensations',
            'teacherPayments', 'totalPaid', 'monthlyHistory', 'currentMonth',
            'enrolledStudents', 'monthPayments', 'exclusions'
        ));
    }

    /**
     * Toggle the exclude_paused flag on a compensation rule — standalone endpoint
     * so the checkbox doesn't depend on the rate form being valid/filled.
     */
    public function saveExcludePaused(Request $request, Teacher $teacher, Group $group)
    {
        $comp = $teacher->groupCompensations()->where('group_id', $group->id)->first();

        if (!$comp) {
            return back()->with('error', 'Configurez d\'abord le taux pour ce groupe.');
        }

        $comp->update(['exclude_paused' => $request->boolean('exclude_paused')]);

        return back();
    }

    public function toggleExclusion(Request $request, Teacher $teacher)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'group_id'   => 'required|exists:groups,id',
            'reason'     => 'nullable|string|max:200',
        ]);

        $existing = TeacherSalaryExclusion::where([
            'teacher_id' => $teacher->id,
            'group_id'   => $request->group_id,
            'student_id' => $request->student_id,
        ])->first();

        if ($existing) {
            $existing->delete();
        } else {
            TeacherSalaryExclusion::create([
                'teacher_id' => $teacher->id,
                'group_id'   => $request->group_id,
                'student_id' => $request->student_id,
                'reason'     => $request->reason,
            ]);
        }

        return back();
    }

    /**
     * Create or update a teacher's compensation for one group.
     * Called from the salary page inline form.
     */
    public function saveCompensation(Request $request, Teacher $teacher, Group $group)
    {
        $model = $teacher->salary_model === 'percentage' ? 'percentage_revenue' : 'fixed_monthly';

        $data = $request->validate([
            'amount'         => 'required_if:salary_model,fixed|nullable|numeric|min:0',
            'percentage'     => 'required_if:salary_model,percentage|nullable|numeric|min:0|max:100',
            'exclude_paused' => 'nullable|boolean',
        ]);

        $teacher->groupCompensations()->updateOrCreate(
            ['group_id' => $group->id],
            [
                'model'          => $model,
                'amount'         => $data['amount'] ?? 0,
                'percentage'     => $data['percentage'] ?? null,
                'exclude_paused' => $request->boolean('exclude_paused'),
            ]
        );

        return back()->with('success', 'Compensation mise à jour pour ' . $group->code . '.');
    }
}
