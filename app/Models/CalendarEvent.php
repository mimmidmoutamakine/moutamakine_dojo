<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    protected $fillable = [
        'title', 'description', 'type', 'color', 'starts_at', 'ends_at',
        'all_day', 'group_id', 'teacher_id', 'group_session_id', 'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
        'all_day'   => 'boolean',
    ];

    public static function typeColor(string $type): string
    {
        $colors = [
            'session'       => '#3b82f6',
            'intro_session' => '#8b5cf6',
            'vacation'      => '#f59e0b',
            'break'         => '#6b7280',
            'compensation'  => '#10b981',
            'payment'       => '#ef4444',
            'salary'        => '#f97316',
        ];
        return $colors[$type] ?? '#3b82f6';
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class, 'group_session_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
