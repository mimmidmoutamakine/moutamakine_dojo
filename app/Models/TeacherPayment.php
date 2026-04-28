<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherPayment extends Model
{
    protected $fillable = [
        'teacher_id', 'group_id', 'amount', 'method',
        'period_month', 'paid_at', 'paid_by', 'notes',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'period_month' => 'date',
        'paid_at'      => 'date',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
