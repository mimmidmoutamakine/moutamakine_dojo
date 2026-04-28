<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupBreak extends Model
{
    protected $fillable = [
        'group_id', 'label', 'starts_at', 'ends_at',
        'scope', 'sessions_missed', 'needs_compensation', 'notes',
    ];

    protected $casts = [
        'starts_at'          => 'date',
        'ends_at'            => 'date',
        'needs_compensation' => 'boolean',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function getDurationDaysAttribute(): int
    {
        return $this->starts_at->diffInDays($this->ends_at) + 1;
    }
}
