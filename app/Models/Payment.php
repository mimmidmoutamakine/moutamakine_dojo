<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class Payment extends Model
{
    protected $fillable = [
        'student_id', 'group_id', 'group_pack_id', 'coupon_id',
        'period_start', 'period_end', 'amount_due', 'amount_paid',
        'coupon_discount', 'status', 'due_date', 'completion_deadline',
        'method', 'paid_at', 'recorded_by', 'notes',
    ];

    protected $casts = [
        'period_start'        => 'date',
        'period_end'          => 'date',
        'due_date'            => 'date',
        'completion_deadline' => 'date',
        'paid_at'             => 'date',
        'amount_due'          => 'decimal:2',
        'amount_paid'         => 'decimal:2',
        'coupon_discount'     => 'decimal:2',
    ];

    const STATUS_PENDING  = 'pending';
    const STATUS_PARTIAL  = 'partial';
    const STATUS_PAID     = 'paid';
    const STATUS_OVERDUE  = 'overdue';
    const STATUS_FROZEN   = 'frozen';
    const STATUS_WAIVED   = 'waived';

    public static function statusColor(string $status): string
    {
        return match($status) {
            'paid'    => 'green',
            'partial' => 'yellow',
            'pending' => 'blue',
            'overdue' => 'red',
            'frozen'  => 'indigo',
            'waived'  => 'gray',
            default   => 'gray',
        };
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function pack(): BelongsTo
    {
        return $this->belongsTo(GroupPack::class, 'group_pack_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getAmountRemainingAttribute(): float
    {
        return max(0, (float)$this->amount_due - (float)$this->amount_paid);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date->isPast() && !in_array($this->status, ['paid', 'frozen', 'waived']);
    }

    public function getDaysOverdueAttribute(): int
    {
        if (!$this->is_overdue) return 0;
        return $this->due_date->diffInDays(now());
    }

    public function getWhatsappUrgencyAttribute(): string
    {
        if (in_array($this->status, ['paid', 'frozen', 'waived'])) return 'none';
        if ($this->days_overdue > 3) return 'danger';
        if ($this->days_overdue > 0) return 'warning';
        if ($this->due_date->diffInDays(now()) <= 3 && !$this->due_date->isPast()) return 'soon';
        return 'normal';
    }

    /** Automatically update status based on amounts and dates */
    public function recalculateStatus(): void
    {
        if (in_array($this->status, ['frozen', 'waived'])) return;

        if ($this->amount_paid >= $this->amount_due) {
            $this->status = self::STATUS_PAID;
        } elseif ($this->amount_paid > 0) {
            $this->status = self::STATUS_PARTIAL;
        } elseif ($this->due_date->isPast()) {
            $this->status = self::STATUS_OVERDUE;
        } else {
            $this->status = self::STATUS_PENDING;
        }

        $this->saveQuietly();
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', ['paid', 'waived']);
    }

    /** Exclude payments belonging to dropped or completed students */
    public function scopeForActiveStudents($query)
    {
        return $query->whereHas('student', fn($q) => $q->whereNotIn('status', ['dropped', 'completed']));
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue')
                     ->orWhere(fn($q) => $q->whereNotIn('status', ['paid','frozen','waived'])
                                          ->where('due_date', '<', now()));
    }

    public function scopeDueSoon($query, int $days = 3)
    {
        return $query->whereNotIn('status', ['paid', 'frozen', 'waived'])
                     ->whereBetween('due_date', [now(), now()->addDays($days)]);
    }

    /**
     * Generate one payment for the new level's first month when a group advances.
     * Only creates if no payment already exists for that period.
     */
    public static function generateForLevelAdvance(
        Student $student,
        GroupLevelConfig $levelConfig,
        \Carbon\Carbon $startDate
    ): void {
        $periodStart = $startDate->copy();
        $periodEnd   = $startDate->copy()->endOfMonth();
        $dueDate     = $startDate->copy();

        // Don't double-create if already exists for this period
        $exists = self::where('student_id', $student->id)
            ->where('period_start', $periodStart->toDateString())
            ->exists();

        if ($exists) return;

        $payment = self::create([
            'student_id'  => $student->id,
            'group_id'    => $student->group_id,
            'period_start'=> $periodStart,
            'period_end'  => $periodEnd,
            'due_date'    => $dueDate,
            'amount_due'  => $levelConfig->monthly_price,
            'amount_paid' => 0,
            'status'      => self::STATUS_PENDING,
            'recorded_by' => auth()->id(),
        ]);

        $payment->recalculateStatus();
    }

    /**
     * Generate one payment per month from enrollment date to current month.
     * Safe to call multiple times — skips months that already have a record.
     */
    public static function generateForNewStudent(Student $student): void
    {
        $group = $student->group;
        if (!$group || !$group->monthly_price || (float) $group->monthly_price <= 0) {
            return;
        }

        $enrolledAt   = ($student->enrolled_at ?? Carbon::today())->copy();
        $today        = Carbon::today();
        $cursor       = $enrolledAt->copy()->startOfMonth();
        $currentMonth = $today->copy()->startOfMonth();

        while ($cursor->lte($currentMonth)) {
            $isFirstMonth = $cursor->isSameMonth($enrolledAt);

            $periodStart = $isFirstMonth ? $enrolledAt->copy() : $cursor->copy();
            $periodEnd   = $cursor->copy()->endOfMonth();

            if ($isFirstMonth) {
                $dueDate = $enrolledAt->copy();
            } else {
                $dueDate = $cursor->copy()->day(5);
            }

            $exists = self::where('student_id', $student->id)
                ->whereYear('period_start', $cursor->year)
                ->whereMonth('period_start', $cursor->month)
                ->exists();

            if ($exists) {
                $cursor->addMonth();
                continue;
            }

            $payment = self::create([
                'student_id'  => $student->id,
                'group_id'    => $student->group_id,
                'period_start'=> $periodStart,
                'period_end'  => $periodEnd,
                'due_date'    => $dueDate,
                'amount_due'  => $group->monthly_price,
                'amount_paid' => 0,
                'status'      => self::STATUS_PENDING,
                'recorded_by' => auth()->id(),
            ]);

            $payment->recalculateStatus();

            $cursor->addMonth();
        }
    }

    /**
     * Ensure all active paying students have payment records up to the current month,
     * and correct any existing unpaid records whose amount_due doesn't match the group price.
     */
    public static function syncAllActiveStudents(): void
    {
        $today      = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd   = $today->copy()->endOfMonth();
        $dueDate    = $monthStart->copy()->day(5);

        $studentsWithRecord = self::whereBetween('due_date', [$monthStart, $monthEnd])
            ->pluck('student_id')
            ->unique();

        // Only ensure the CURRENT month has a record — never backfill historical gaps.
        // generateForNewStudent (called on fresh enrollment) handles full backfill.
        Student::with('group')
            ->where('status', 'active')
            ->whereNotIn('id', $studentsWithRecord)
            ->whereHas('group', fn($q) => $q->where('monthly_price', '>', 0))
            ->get()
            ->each(function ($student) use ($monthStart, $monthEnd, $dueDate) {
                $exists = self::where('student_id', $student->id)
                    ->whereYear('period_start', $monthStart->year)
                    ->whereMonth('period_start', $monthStart->month)
                    ->exists();

                if (!$exists) {
                    $payment = self::create([
                        'student_id'  => $student->id,
                        'group_id'    => $student->group_id,
                        'period_start'=> $monthStart,
                        'period_end'  => $monthEnd,
                        'due_date'    => $dueDate,
                        'amount_due'  => $student->group->monthly_price,
                        'amount_paid' => 0,
                        'status'      => self::STATUS_PENDING,
                        'recorded_by' => auth()->id(),
                    ]);
                    $payment->recalculateStatus();
                }
            });

        // Auto-correct amount_due for any unpaid payment that doesn't match its group's current price
        DB::table('groups')
            ->where('monthly_price', '>', 0)
            ->select('id', 'monthly_price')
            ->get()
            ->each(function ($group) {
                DB::table('payments')
                    ->where('group_id', $group->id)
                    ->whereIn('status', ['pending', 'overdue'])
                    ->where('amount_paid', 0)
                    ->where('amount_due', '!=', $group->monthly_price)
                    ->update(['amount_due' => $group->monthly_price]);
            });
    }
}
