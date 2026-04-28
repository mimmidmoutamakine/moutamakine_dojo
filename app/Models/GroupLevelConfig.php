<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class GroupLevelConfig extends Model
{
    protected $fillable = [
        'group_id', 'level', 'order', 'months', 'delay_days', 'delay_note',
        'monthly_price', 'pack_price', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'pack_price'    => 'decimal:2',
        'delay_days'    => 'integer',
        'started_at'    => 'date',
        'completed_at'  => 'date',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** Expected end date: months + any declared delay in days */
    public function getExpectedEndDateAttribute(): ?Carbon
    {
        if (!$this->started_at) return null;
        $end = $this->started_at->copy()->addMonths($this->months);
        if (($this->delay_days ?? 0) > 0) {
            $end->addDays($this->delay_days);
        }
        return $end;
    }

    /** Human-readable delay label, e.g. "3 semaines" or "45 jours" */
    public function getDelayLabelAttribute(): ?string
    {
        $d = $this->delay_days ?? 0;
        if ($d <= 0) return null;
        if ($d % 30 === 0) return ($d / 30).' mois';
        if ($d % 7 === 0)  return ($d / 7).' sem.';
        return $d.' j';
    }

    public function getDueToAdvanceAttribute(): bool
    {
        return $this->started_at !== null
            && $this->completed_at === null
            && Carbon::today()->gte($this->expected_end_date);
    }

    public function getStatusAttribute(): string
    {
        if ($this->completed_at) return 'completed';
        if ($this->started_at)   return 'active';
        return 'pending';
    }
}
