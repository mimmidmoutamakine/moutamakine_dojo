<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupPack extends Model
{
    protected $fillable = ['group_id', 'label', 'months', 'price', 'is_default'];

    protected $casts = [
        'price'      => 'decimal:2',
        'is_default' => 'boolean',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
