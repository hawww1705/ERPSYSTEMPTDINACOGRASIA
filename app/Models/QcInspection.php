<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QcInspection extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'inspection_date' => 'date',
        'aroma_pass' => 'boolean',
        'texture_pass' => 'boolean',
        'weight_pass' => 'boolean',
        'packaging_pass' => 'boolean',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
