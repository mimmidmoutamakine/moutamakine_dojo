<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formation extends Model
{
    protected $fillable = [
        'name', 'language', 'level', 'code',
        'description', 'duration_weeks', 'reference_price', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'reference_price' => 'decimal:2',
    ];

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
