<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    protected $fillable = ['name', 'capacity', 'is_active', 'is_default'];

    protected $casts = [
        'is_active'  => 'boolean',
        'is_default' => 'boolean',
    ];

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GroupSession::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
