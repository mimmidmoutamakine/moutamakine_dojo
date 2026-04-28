<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrDocument extends Model
{
    protected $fillable = [
        'hr_profile_id', 'type', 'label', 'file_path', 'issued_at', 'expires_at', 'notes',
    ];

    protected $casts = [
        'issued_at'  => 'date',
        'expires_at' => 'date',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(HrProfile::class, 'hr_profile_id');
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->expires_at && $this->expires_at->isFuture()
               && $this->expires_at->diffInDays(now()) <= 30;
    }
}
