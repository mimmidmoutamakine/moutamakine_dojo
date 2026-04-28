<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FrozenBalanceLedger extends Model
{
    protected $fillable = [
        'student_id', 'payment_id', 'type', 'amount_consumed',
        'amount_frozen', 'sessions_consumed', 'effective_date', 'reason', 'recorded_by',
    ];

    protected $casts = [
        'amount_consumed'  => 'decimal:2',
        'amount_frozen'    => 'decimal:2',
        'sessions_consumed'=> 'decimal:1',
        'effective_date'   => 'date',
    ];

    const TYPE_FREEZE     = 'freeze';
    const TYPE_USE        = 'use';
    const TYPE_REFUND     = 'refund';
    const TYPE_ADJUSTMENT = 'adjustment';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
