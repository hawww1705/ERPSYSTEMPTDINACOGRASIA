<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionPlan extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'target_qty' => 'decimal:2',
        'produced_qty' => 'decimal:2',
        'is_oem' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function oemCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'oem_customer_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }
}
