<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'full_name', 'phone', 'whatsapp', 'email', 'age_range',
        'birth_date', 'address', 'status', 'group_id', 'lead_id',
        'enrolled_at', 'notes',
    ];

    protected $casts = [
        'birth_date'  => 'date',
        'enrolled_at' => 'date',
    ];

    const STATUS_ACTIVE    = 'active';
    const STATUS_PAUSED    = 'paused';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DROPPED   = 'dropped';
    const STATUS_PENDING   = 'pending';

    public static function statusColor(string $status): string
    {
        return match($status) {
            'active'    => 'green',
            'paused'    => 'yellow',
            'completed' => 'blue',
            'dropped'   => 'red',
            default     => 'gray',
        };
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('due_date');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->latest('purchased_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class)->latest();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    public function frozenBalanceLedger(): HasMany
    {
        return $this->hasMany(FrozenBalanceLedger::class)->latest();
    }

    public function requestedItems(): HasMany
    {
        return $this->hasMany(RequestedItem::class)->where('status', 'pending');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(StudentFollowUp::class)->latest();
    }

    public function openFollowUps(): HasMany
    {
        return $this->hasMany(StudentFollowUp::class)->whereNull('resolved_at');
    }

    /** Total frozen credit available for this student */
    public function getFrozenBalanceAttribute(): float
    {
        return (float) $this->frozenBalanceLedger()
            ->selectRaw('
                SUM(CASE WHEN type NOT IN ("use","refund") THEN amount_frozen ELSE 0 END)
                - SUM(CASE WHEN type IN ("use","refund") THEN amount_frozen ELSE 0 END)
                as balance
            ')
            ->value('balance') ?? 0;
    }

    /** Earliest unpaid/overdue payment — eager-loadable via ofMany, avoids N+1 */
    public function activePayment(): HasOne
    {
        return $this->hasOne(Payment::class)->ofMany(
            ['due_date' => 'min'],
            fn($q) => $q->whereIn('status', ['pending', 'partial', 'overdue'])
        );
    }

    /** Most recent payment of any status — eager-loadable fallback */
    public function lastPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany('due_date');
    }

    /** Next actionable payment — uses eager-loaded relations when available */
    public function getNextPaymentAttribute(): ?Payment
    {
        if ($this->relationLoaded('activePayment') || $this->relationLoaded('lastPayment')) {
            return $this->activePayment ?? $this->lastPayment;
        }
        return $this->payments()
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->reorder('due_date', 'asc')
            ->first()
            ?? $this->payments()->reorder('due_date', 'desc')->first();
    }

    /** Pending requested items count */
    public function getPendingRequestsCountAttribute(): int
    {
        return $this->hasMany(RequestedItem::class)->where('status', 'pending')->count();
    }

    /** Unpaid purchases total */
    public function getUnpaidPurchasesTotalAttribute(): float
    {
        return (float) $this->purchases()
            ->whereIn('status', ['unpaid', 'partial'])
            ->sum(\DB::raw('total_amount - amount_paid'));
    }

    /** WhatsApp-normalized phone */
    public function getWhatsappNumberAttribute(): string
    {
        $num = $this->whatsapp ?: $this->phone;
        if (!$num) return '';
        $num = preg_replace('/\s+/', '', $num);
        if (str_starts_with($num, '0')) {
            $num = '+212'.substr($num, 1);
        }
        return $num;
    }

    /** Update status and log history */
    public function changeStatus(string $newStatus, ?string $note = null): void
    {
        $old = $this->status;
        $this->update(['status' => $newStatus]);

        StudentStatusHistory::create([
            'student_id'  => $this->id,
            'from_status' => $old,
            'to_status'   => $newStatus,
            'changed_by'  => auth()->id(),
            'note'        => $note,
        ]);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeByGroup($query, int $groupId)
    {
        return $query->where('group_id', $groupId);
    }
}
