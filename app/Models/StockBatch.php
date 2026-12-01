<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'manufactured_at' => 'date',
        'expired_at' => 'date',
        'initial_qty' => 'decimal:2',
        'current_qty' => 'decimal:2',
        'unit_cost' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function getItemNameAttribute(): string
    {
        return $this->item_type === 'product'
            ? ($this->product?->name ?? '-')
            : ($this->material?->name ?? '-');
    }

    public function getItemCodeAttribute(): string
    {
        return $this->item_type === 'product'
            ? ($this->product?->sku ?? '-')
            : ($this->material?->code ?? '-');
    }

    public function getDaysToExpiryAttribute(): ?int
    {
        if (! $this->expired_at) {
            return null;
        }
        return (int) now()->startOfDay()->diffInDays($this->expired_at->startOfDay(), false);
    }
}
