<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestedItem extends Model
{
    protected $fillable = [
        'student_id', 'item_name', 'quantity', 'stock_item_id',
        'status', 'requested_at', 'fulfilled_at', 'notes',
    ];

    protected $casts = [
        'requested_at' => 'date',
        'fulfilled_at' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
