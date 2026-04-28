<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrProfile extends Model
{
    use SoftDeletes;

    protected $table = 'hr_profiles';

    protected $fillable = [
        'user_id', 'full_name', 'phone', 'email', 'cin', 'cnss', 'rib',
        'address', 'birth_date', 'role_title', 'contract_type', 'hire_date',
        'contract_end', 'base_salary', 'status', 'notes',
    ];

    protected $casts = [
        'birth_date'   => 'date',
        'hire_date'    => 'date',
        'contract_end' => 'date',
        'base_salary'  => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HrDocument::class);
    }

    public function getExpiringDocumentsAttribute()
    {
        return $this->documents()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(30))
            ->get();
    }
}
