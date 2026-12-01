<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'hpp_cost' => 'decimal:2',
        'min_stock' => 'decimal:2',
        'is_oem' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function oemCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'oem_customer_id');
    }

    public function boms(): HasMany
    {
        return $this->hasMany(Bom::class);
    }

    public function activeBom(): HasOne
    {
        return $this->hasOne(Bom::class)->where('status', 'Aktif')->latestOfMany();
    }

    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class, 'product_id')->where('item_type', 'product');
    }

    public function getCurrentStockAttribute(): float
    {
        return (float) $this->stockBatches()->where('status', 'Tersedia')->sum('current_qty');
    }
}
