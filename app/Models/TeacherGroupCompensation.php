<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherGroupCompensation extends Model
{
    protected $table = 'teacher_group_compensations';

    protected $fillable = [
        'teacher_id', 'group_id', 'model', 'amount', 'percentage',
        'exclude_paused', 'effective_from', 'effective_to', 'notes',
    ];

    protected $casts = [
        'amount'         => 'decimal:2',
        'percentage'     => 'decimal:2',
        'exclude_paused' => 'boolean',
        'effective_from' => 'date',
        'effective_to'   => 'date',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
