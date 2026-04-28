<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'full_name', 'phone', 'email', 'specialty',
        'payment_method', 'salary_model', 'contract_notes', 'rib',
        'is_active', 'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function groupCompensations(): HasMany
    {
        return $this->hasMany(TeacherGroupCompensation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TeacherPayment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(TeacherAttendance::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Total unpaid salary across all active groups */
    public function getUnpaidSalaryAttribute(): float
    {
        // Sum of compensation amounts not yet paid this period
        return 0; // Calculated in service layer
    }
}
