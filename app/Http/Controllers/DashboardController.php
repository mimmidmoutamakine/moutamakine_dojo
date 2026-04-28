<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Student;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Teacher;
use App\Models\GroupSession;
use App\Services\SalaryCalculator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        Payment::syncAllActiveStudents();

        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd   = $today->copy()->endOfMonth();

        // ── Core counts ──
        $stats = [
            'active_groups'  => Group::where('status', 'active')->count(),
            'total_students' => Student::where('status', 'active')->count(),
            'total_leads'    => Lead::whereIn('status', ['new','contacted','intro','confirmed'])
                                    ->where('is_converted', false)->count(),
            'teachers_count' => Teacher::where('is_active', true)->count(),
        ];

        // ── Revenue this month ──
        $collectedMonth = Payment::whereMonth('paid_at', $today->month)
            ->whereYear('paid_at', $today->year)
            ->where('status', 'paid')
            ->sum('amount_paid');

        // Expected = sum of monthly_price for all active students in paying groups
        // (independent of whether payment records exist — catches missing records)
        $expectedMonth = DB::table('students')
            ->join('groups', 'students.group_id', '=', 'groups.id')
            ->where('students.status', 'active')
            ->whereNull('students.deleted_at')
            ->where('groups.monthly_price', '>', 0)
            ->sum('groups.monthly_price');

        $collectionRate = $expectedMonth > 0
            ? min(100, round($collectedMonth / $expectedMonth * 100))
            : 0;

        // Students who have no payment record at all for this month
        $studentsWithRecordThisMonth = Payment::whereBetween('due_date', [$monthStart, $monthEnd])
            ->pluck('student_id')
            ->unique();

        $missingPaymentsCount = DB::table('students')
            ->join('groups', 'students.group_id', '=', 'groups.id')
            ->where('students.status', 'active')
            ->whereNull('students.deleted_at')
            ->where('groups.monthly_price', '>', 0)
            ->whereNotIn('students.id', $studentsWithRecordThisMonth)
            ->count();

        // ── Payment alerts ──
        $paymentStats = [
            'overdue'        => Payment::forActiveStudents()->where('due_date', '<', $today)
                                    ->whereNotIn('status', ['paid','frozen','waived'])->count(),
            'due_today'      => Payment::forActiveStudents()->whereDate('due_date', $today)
                                    ->whereNotIn('status', ['paid','frozen','waived'])->count(),
            'due_soon'       => Payment::forActiveStudents()
                                    ->whereBetween('due_date', [$today->copy()->addDay(), $today->copy()->addDays(5)])
                                    ->whereNotIn('status', ['paid','frozen','waived'])->count(),
            'partial'        => Payment::forActiveStudents()->where('status', 'partial')->count(),
        ];

        // ── Today's sessions (exclude intro — shown separately) ──
        $todaySessions = GroupSession::whereDate('scheduled_at', $today)
            ->where('type', '!=', 'intro')
            ->with(['group.teacher', 'group.classroom', 'classroom'])
            ->withCount('studentAttendances')
            ->orderBy('scheduled_at')
            ->get();

        $todayIntroSessions = GroupSession::whereDate('scheduled_at', $today)
            ->where('type', 'intro')
            ->with(['group.teacher'])
            ->orderBy('scheduled_at')
            ->get();

        // ── Overdue payments (actionable list) ──
        $overduePayments = Payment::forActiveStudents()
            ->where('due_date', '<', $today)
            ->whereNotIn('status', ['paid','frozen','waived'])
            ->with(['student.group'])
            ->orderByRaw('due_date ASC')
            ->limit(10)
            ->get();

        // ── Teachers: who has unpaid salary this month ──
        $teachersToPay = Teacher::active()
            ->whereHas('groupCompensations')
            ->get()
            ->map(function (Teacher $teacher) {
                $rows = SalaryCalculator::forMonth($teacher, now());
                return [
                    'teacher'         => $teacher,
                    'rows'            => $rows,
                    'total_earned'    => $rows->sum('earned'),
                    'total_remaining' => $rows->sum('remaining'),
                ];
            })
            ->filter(fn($item) => $item['total_remaining'] > 0)
            ->sortByDesc('total_remaining')
            ->values();

        // ── Hot leads ──
        $hotLeads = Lead::whereIn('status', ['contacted', 'intro', 'confirmed'])
            ->where('is_converted', false)
            ->latest('updated_at')
            ->limit(6)
            ->get();

        return view('dashboard.index', compact(
            'stats', 'paymentStats',
            'collectedMonth', 'expectedMonth', 'collectionRate',
            'missingPaymentsCount',
            'todaySessions', 'todayIntroSessions',
            'overduePayments', 'teachersToPay', 'hotLeads',
            'today'
        ));
    }
}
