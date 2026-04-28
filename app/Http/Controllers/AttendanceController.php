<?php

namespace App\Http\Controllers;

use App\Models\GroupSession;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use App\Notifications\InactiveStudentPresent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $today    = Carbon::today();
        $dateFrom = $request->date_from ? Carbon::parse($request->date_from) : $today->copy()->subDays(7);
        $dateTo   = $request->date_to   ? Carbon::parse($request->date_to)   : $today->copy()->addDays(14);

        $sessions = GroupSession::with(['group.teacher', 'studentAttendances', 'teacherAttendance'])
            ->whereBetween('scheduled_at', [$dateFrom->startOfDay(), $dateTo->endOfDay()]);

        if (auth()->user()->isTeacher()) {
            $sessions->whereHas('group', fn($q) =>
                $q->where('teacher_id', auth()->user()->teacher_id)
            );
        }

        if ($request->group_id) {
            $sessions->where('group_id', $request->group_id);
        }

        $sessions = $sessions->orderBy('scheduled_at', 'asc')->paginate(20)->withQueryString();
        $groups   = Group::whereIn('status', ['active', 'intro'])->orderBy('code')->get();

        return view('attendance.index', compact('sessions', 'groups', 'dateFrom', 'dateTo'));
    }

    public function session(GroupSession $session)
    {
        $session->load(['group.teacher', 'group.students', 'studentAttendances', 'teacherAttendance']);

        $attendanceMap = $session->studentAttendances->keyBy('student_id');

        $activeStudents   = $session->group?->students?->where('status', 'active') ?? collect();
        $inactiveStudents = $session->group?->students
            ?->whereIn('status', ['paused', 'dropped'])
            ->sortBy('full_name')
            ?? collect();

        $allStudentIds = $session->group?->students?->pluck('id') ?? collect();

        // Last 5 conducted sessions in this group (excluding current) for history dots
        $recentSessionIds = GroupSession::where('group_id', $session->group_id)
            ->where('id', '!=', $session->id)
            ->where('status', 'conducted')
            ->orderByDesc('scheduled_at')
            ->limit(5)
            ->pluck('id');

        $recentHistory = StudentAttendance::whereIn('group_session_id', $recentSessionIds)
            ->whereIn('student_id', $allStudentIds)
            ->orderByDesc('group_session_id')
            ->get()
            ->groupBy('student_id')
            ->map(fn($records) => $records->take(5));

        // Total absence count per student in this group
        $absentCounts = StudentAttendance::where('group_id', $session->group_id)
            ->whereIn('student_id', $allStudentIds)
            ->where('status', 'absent')
            ->selectRaw('student_id, COUNT(*) as cnt')
            ->groupBy('student_id')
            ->pluck('cnt', 'student_id');

        return view('attendance.session', compact(
            'session', 'activeStudents', 'inactiveStudents',
            'attendanceMap', 'recentHistory', 'absentCounts'
        ));
    }

    public function saveSession(Request $request, GroupSession $session)
    {
        if (auth()->user()->isTeacher()) {
            $teacher = auth()->user()->teacher;
            abort_unless($teacher && $session->group?->teacher_id === $teacher->id, 403);
        }

        $request->validate([
            'students'           => 'array',
            'students.*.id'      => 'required|exists:students,id',
            'students.*.status'  => 'required|in:present,absent,late,excused',
            'inactive'           => 'array',
            'inactive.*.id'      => 'required|exists:students,id',
            'inactive.*.status'  => 'required|in:present,absent,late,excused',
            'teacher_status'     => 'nullable|in:present,absent,late',
        ]);

        foreach ($request->students ?? [] as $s) {
            StudentAttendance::updateOrCreate(
                ['student_id' => $s['id'], 'group_session_id' => $session->id],
                [
                    'group_id'    => $session->group_id,
                    'status'      => $s['status'],
                    'note'        => $s['note'] ?? null,
                    'recorded_by' => auth()->id(),
                ]
            );
        }

        // Inactive students (paused / dropped) — notify admins if non-absent
        $alertedStudents = []; // [student_id => attendance_status]
        foreach ($request->inactive ?? [] as $s) {
            StudentAttendance::updateOrCreate(
                ['student_id' => $s['id'], 'group_session_id' => $session->id],
                [
                    'group_id'    => $session->group_id,
                    'status'      => $s['status'],
                    'note'        => $s['note'] ?? null,
                    'recorded_by' => auth()->id(),
                ]
            );

            if ($s['status'] !== 'absent') {
                $alertedStudents[$s['id']] = $s['status'];
            }
        }

        if (!empty($alertedStudents)) {
            $students = Student::whereIn('id', array_keys($alertedStudents))->get();
            $admins   = User::role('admin')->get();
            foreach ($students as $student) {
                Notification::send(
                    $admins,
                    new InactiveStudentPresent($student, $session, $alertedStudents[$student->id])
                );
            }
        }

        if ($request->teacher_status && $session->group?->teacher_id) {
            TeacherAttendance::updateOrCreate(
                ['teacher_id' => $session->group->teacher_id, 'group_session_id' => $session->id],
                [
                    'group_id'    => $session->group_id,
                    'status'      => $request->teacher_status,
                    'recorded_by' => auth()->id(),
                ]
            );
        }

        $session->update(['status' => 'conducted', 'conducted_at' => now()]);

        return redirect()->route('attendance.session', $session)
            ->with('success', 'Présences enregistrées.');
    }

    public function updateStudent(Request $request)
    {
        $request->validate([
            'student_id'       => 'required|exists:students,id',
            'group_session_id' => 'required|exists:group_sessions,id',
            'status'           => 'required|in:present,absent,late,excused',
        ]);

        $session = GroupSession::findOrFail($request->group_session_id);

        if (auth()->user()->isTeacher()) {
            $teacher = auth()->user()->teacher;
            abort_unless($teacher && $session->group?->teacher_id === $teacher->id, 403);
        }

        StudentAttendance::updateOrCreate(
            ['student_id' => $request->student_id, 'group_session_id' => $request->group_session_id],
            ['group_id' => $session->group_id, 'status' => $request->status, 'recorded_by' => auth()->id()]
        );

        return response()->json(['ok' => true]);
    }
}
