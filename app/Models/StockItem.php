<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'category', 'type', 'code', 'unit_price', 'quantity',
        'low_stock_threshold', 'supplier', 'book_language', 'book_level',
        'book_author', 'book_publisher', 'formation_id', 'is_active', 'notes',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'is_active'  => 'boolean',
    ];

    const CATEGORY_BOOK     = 'book';
    const CATEGORY_SUPPLIES = 'supplies';
    const CATEGORY_PRINTED  = 'printed';
    const CATEGORY_SERVICE  = 'service';
    const CATEGORY_MISC     = 'misc';

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->quantity <= $this->low_stock_threshold && $this->quantity > 0;
    }

    public function getIsOutOfStockAttribute(): bool
    {
        return $this->quantity === 0;
    }

    /** Reduce stock and log movement */
    public function sell(int $qty, float $unitPrice, ?int $purchaseId = null): void
    {
        $newQty = max(0, $this->quantity - $qty);
        $this->update(['quantity' => $newQty]);

        StockMovement::create([
            'stock_item_id'  => $this->id,
            'type'           => 'sale',
            'quantity_change'=> -$qty,
            'quantity_after' => $newQty,
            'unit_price'     => $unitPrice,
            'reference_type' => 'purchase',
            'reference_id'   => $purchaseId,
            'recorded_by'    => auth()->id(),
        ]);
    }

    /** Add stock */
    public function restock(int $qty, ?string $notes = null): void
    {
        $newQty = $this->quantity + $qty;
        $this->update(['quantity' => $newQty]);

        StockMovement::create([
            'stock_item_id'  => $this->id,
            'type'           => 'restock',
            'quantity_change'=> $qty,
            'quantity_after' => $newQty,
            'recorded_by'    => auth()->id(),
            'notes'          => $notes,
        ]);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeBooks($query)
    {
        return $query->where('category', self::CATEGORY_BOOK);
    }

    public function scopeLowStock($query)
    {
        return $query->whereRaw('quantity <= low_stock_threshold')->where('quantity', '>', 0);
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('quantity', 0);
    }
}
