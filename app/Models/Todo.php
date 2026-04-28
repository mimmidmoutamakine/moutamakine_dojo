<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Todo extends Model
{
    protected $fillable = [
        'user_id', 'title', 'notes', 'status', 'quadrant', 'due_date', 'sort_order',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    const QUADRANTS = [
        'q1' => ['label' => 'Urgent + Important', 'short' => 'Faire maintenant', 'color' => 'red'],
        'q2' => ['label' => 'Important',           'short' => 'Planifier',        'color' => 'blue'],
        'q3' => ['label' => 'Urgent',              'short' => 'Déléguer',         'color' => 'amber'],
        'q4' => ['label' => 'Ni urgent ni import.','short' => 'Éliminer',         'color' => 'gray'],
    ];

    const STATUSES = [
        'todo'  => ['label' => 'À faire',  'next' => 'doing', 'prev' => null],
        'doing' => ['label' => 'En cours', 'next' => 'done',  'prev' => 'todo'],
        'done'  => ['label' => 'Terminé',  'next' => null,    'prev' => 'doing'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date
            && $this->status !== 'done'
            && $this->due_date->lt(Carbon::today());
    }

    public function getIsDueTodayAttribute(): bool
    {
        return $this->due_date
            && $this->status !== 'done'
            && $this->due_date->isToday();
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
