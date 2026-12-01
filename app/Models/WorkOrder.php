<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WorkOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'planned_qty' => 'decimal:2',
        'good_qty' => 'decimal:2',
        'reject_qty' => 'decimal:2',
        'estimated_hpp_total' => 'decimal:2',
        'planned_start_date' => 'date',
        'planned_end_date' => 'date',
        'actual_completed_at' => 'datetime',
        'materials_consumed' => 'boolean',
        'is_oem' => 'boolean',
    ];

    public function productionPlan(): BelongsTo
    {
        return $this->belongsTo(ProductionPlan::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }

    public function materialWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_material_id');
    }

    public function finishedWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_finished_id');
    }

    public function oemCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'oem_customer_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(WorkOrderMaterial::class);
    }

    public function qcInspection(): HasOne
    {
        return $this->hasOne(QcInspection::class)->latestOfMany();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
