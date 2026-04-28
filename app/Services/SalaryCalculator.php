<?php

namespace App\Services;

use App\Models\Teacher;
use App\Models\TeacherGroupCompensation;
use App\Models\TeacherPayment;
use App\Models\TeacherSalaryExclusion;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SalaryCalculator
{
    /**
     * Calculate the salary earned by a teacher for a given month.
     *
     * For percentage_revenue: base = enrolled student count × monthly price.
     *   - Always includes active students.
     *   - Includes paused students unless comp->exclude_paused is true.
     *
     * Returns a Collection of rows, one per active compensation rule:
     * [
     *   'group'          => Group,
     *   'comp'           => TeacherGroupCompensation,
     *   'model'          => string,
     *   'detail'         => string,
     *   'student_count'  => int,
     *   'earned'         => float,
     *   'paid'           => float,
     *   'remaining'      => float,
     * ]
     */
    public static function forMonth(Teacher $teacher, Carbon $month): Collection
    {
        $yearMonth = $month->copy()->startOfMonth();

        return $teacher->groupCompensations()
            ->with('group.students')
            ->where(function ($q) use ($yearMonth) {
                $q->whereNull('effective_from')
                  ->orWhere('effective_from', '<=', $yearMonth->copy()->endOfMonth());
            })
            ->where(function ($q) use ($yearMonth) {
                $q->whereNull('effective_to')
                  ->orWhere('effective_to', '>=', $yearMonth);
            })
            ->get()
            ->map(function (TeacherGroupCompensation $comp) use ($teacher, $yearMonth) {
                $studentCount = static::enrolledCount($comp);
                $earned       = static::computeEarned($comp, $studentCount);
                $paid         = TeacherPayment::where('teacher_id', $teacher->id)
                    ->where('group_id', $comp->group_id)
                    ->whereYear('period_month', $yearMonth->year)
                    ->whereMonth('period_month', $yearMonth->month)
                    ->sum('amount');

                return [
                    'group'         => $comp->group,
                    'comp'          => $comp,
                    'model'         => $comp->model,
                    'detail'        => static::describeEarned($comp, $studentCount),
                    'student_count' => $studentCount,
                    'earned'        => round((float) $earned, 2),
                    'paid'          => round((float) $paid, 2),
                    'remaining'     => round(max(0, (float) $earned - (float) $paid), 2),
                ];
            });
    }

    /**
     * Return a monthly summary for a teacher (last N months).
     */
    public static function monthlyHistory(Teacher $teacher, int $limit = 6): array
    {
        $months = [];
        $cursor = Carbon::now()->startOfMonth();

        for ($i = 0; $i < $limit; $i++) {
            $rows        = static::forMonth($teacher, $cursor->copy());
            $totalEarned = $rows->sum('earned');
            $totalPaid   = $rows->sum('paid');

            $months[] = [
                'month'           => $cursor->copy(),
                'rows'            => $rows,
                'total_earned'    => $totalEarned,
                'total_paid'      => $totalPaid,
                'total_remaining' => round(max(0, $totalEarned - $totalPaid), 2),
            ];

            $cursor->subMonth();
        }

        return $months;
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * Count the students that should be included in the salary base.
     * Always counts active; counts paused unless exclude_paused = true.
     * Also skips any students in teacher_salary_exclusions for this teacher+group.
     */
    public static function enrolledCount(TeacherGroupCompensation $comp): int
    {
        if (!$comp->group) return 0;

        $statuses = ['active'];
        if (!$comp->exclude_paused) {
            $statuses[] = 'paused';
        }

        $excludedIds = TeacherSalaryExclusion::where('teacher_id', $comp->teacher_id)
            ->where('group_id', $comp->group_id)
            ->pluck('student_id');

        // Use the already-loaded relation if available, otherwise query
        if ($comp->relationLoaded('group') && $comp->group->relationLoaded('students')) {
            return $comp->group->students
                ->whereIn('status', $statuses)
                ->whereNotIn('id', $excludedIds)
                ->count();
        }

        return $comp->group->students()
            ->whereIn('status', $statuses)
            ->whereNotIn('id', $excludedIds)
            ->count();
    }

    private static function computeEarned(TeacherGroupCompensation $comp, int $studentCount): float
    {
        if ($comp->model === 'percentage_revenue') {
            if (!$comp->percentage || !$comp->group) return 0;
            $base = $studentCount * (float) $comp->group->monthly_price;
            return round($base * (float) $comp->percentage / 100, 2);
        }

        // fixed_monthly: amount = per-student rate → salary scales with enrolled count
        return round($studentCount * (float) $comp->amount, 2);
    }

    private static function describeEarned(TeacherGroupCompensation $comp, int $studentCount): string
    {
        $label = $comp->exclude_paused ? 'actifs' : 'actifs+pause';

        if ($comp->model === 'percentage_revenue') {
            $price = (float) ($comp->group?->monthly_price ?? 0);
            $base  = $studentCount * $price;
            return $comp->percentage . '% × ' . $studentCount . ' ét. (' . $label . ')'
                 . ' × ' . number_format($price, 0) . ' Dh'
                 . ' = ' . number_format($base * (float) $comp->percentage / 100, 0) . ' Dh';
        }

        // fixed_monthly
        return number_format((float) $comp->amount, 0) . ' Dh × ' . $studentCount . ' ét. (' . $label . ')'
             . ' = ' . number_format($studentCount * (float) $comp->amount, 0) . ' Dh';
    }
}
