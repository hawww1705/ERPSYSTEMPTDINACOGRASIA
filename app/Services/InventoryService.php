<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(
        protected DocumentNumberService $docNumber
    ) {}

    public function addStock(array $params): StockBatch
    {
        return DB::transaction(function () use ($params) {
            $itemType = $params['item_type']; // 'product' or 'material'
            $productId = $itemType === 'product' ? $params['item_id'] : null;
            $materialId = $itemType === 'material' ? $params['item_id'] : null;
            $qty = (float) $params['quantity'];
            $unitCost = (float) ($params['unit_cost'] ?? 0);

            $batch = StockBatch::firstOrNew([
                'item_type' => $itemType,
                'product_id' => $productId,
                'material_id' => $materialId,
                'warehouse_id' => $params['warehouse_id'],
                'batch_number' => $params['batch_number'],
            ]);

            if (! $batch->exists) {
                $batch->manufactured_at = $params['manufactured_at'] ?? now()->toDateString();
                $batch->expired_at = $params['expired_at'] ?? null;
                $batch->initial_qty = $qty;
                $batch->current_qty = $qty;
                $batch->unit_cost = $unitCost;
                $batch->source_type = $params['source_type'] ?? 'OPENING';
                $batch->source_ref = $params['source_ref'] ?? null;
                $batch->status = 'Tersedia';
            } else {
                $batch->current_qty = (float) $batch->current_qty + $qty;
                $batch->status = $batch->current_qty > 0 ? 'Tersedia' : 'Habis';
                if ($unitCost > 0) {
                    $batch->unit_cost = $unitCost;
                }
            }
            $batch->save();

            $balanceAfter = $this->currentTotalQty($itemType, $params['item_id'], $params['warehouse_id']);

            StockMovement::create([
                'movement_number' => $this->docNumber->next('MOV'),
                'movement_date' => $params['movement_date'] ?? now(),
                'item_type' => $itemType,
                'product_id' => $productId,
                'material_id' => $materialId,
                'warehouse_id' => $params['warehouse_id'],
                'stock_batch_id' => $batch->id,
                'direction' => 'IN',
                'movement_type' => $params['movement_type'] ?? 'IN_GRN',
                'quantity' => $qty,
                'unit_cost' => $unitCost,
                'balance_after' => $balanceAfter,
                'reference_type' => $params['source_type'] ?? null,
                'reference_number' => $params['source_ref'] ?? null,
                'notes' => $params['notes'] ?? null,
                'user_id' => Auth::id(),
            ]);

            return $batch;
        });
    }

    /**
     * Deduct stock strictly following FEFO (First Expired, First Out).
     * Returns batch allocation details: [['batch_id' => ..., 'batch_number' => ..., 'expired_at' => ..., 'qty' => ...]]
     */
    public function deductStockFefo(array $params): array
    {
        return DB::transaction(function () use ($params) {
            $itemType = $params['item_type'];
            $itemId = $params['item_id'];
            $warehouseId = $params['warehouse_id'] ?? null;
            $remaining = (float) $params['quantity'];
            $allocations = [];

            $query = StockBatch::where('item_type', $itemType)
                ->where($itemType === 'product' ? 'product_id' : 'material_id', $itemId)
                ->where('status', 'Tersedia')
                ->where('current_qty', '>', 0);

            if ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            }

            // FEFO ordering: earliest expiration date first, nulls last
            $batches = $query
                ->orderByRaw('CASE WHEN expired_at IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('expired_at', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            // If specific warehouse doesn't have enough, also check other warehouses smoothly
            if ($warehouseId && $batches->sum('current_qty') < $remaining) {
                $otherBatches = StockBatch::where('item_type', $itemType)
                    ->where($itemType === 'product' ? 'product_id' : 'material_id', $itemId)
                    ->where('warehouse_id', '!=', $warehouseId)
                    ->where('status', 'Tersedia')
                    ->where('current_qty', '>', 0)
                    ->orderByRaw('CASE WHEN expired_at IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('expired_at', 'asc')
                    ->lockForUpdate()
                    ->get();
                $batches = $batches->concat($otherBatches);
            }

            foreach ($batches as $batch) {
                if ($remaining <= 0.0001) {
                    break;
                }

                $take = min((float) $batch->current_qty, $remaining);
                $batch->current_qty = round((float) $batch->current_qty - $take, 2);
                if ($batch->current_qty <= 0) {
                    $batch->current_qty = 0;
                    $batch->status = 'Habis';
                }
                $batch->save();

                $balanceAfter = $this->currentTotalQty($itemType, $itemId, $batch->warehouse_id);

                StockMovement::create([
                    'movement_number' => $this->docNumber->next('MOV'),
                    'movement_date' => $params['movement_date'] ?? now(),
                    'item_type' => $itemType,
                    'product_id' => $itemType === 'product' ? $itemId : null,
                    'material_id' => $itemType === 'material' ? $itemId : null,
                    'warehouse_id' => $batch->warehouse_id,
                    'stock_batch_id' => $batch->id,
                    'direction' => 'OUT',
                    'movement_type' => $params['movement_type'] ?? 'OUT_SALES',
                    'quantity' => $take,
                    'unit_cost' => $batch->unit_cost,
                    'balance_after' => $balanceAfter,
                    'reference_type' => $params['reference_type'] ?? null,
                    'reference_number' => $params['reference_number'] ?? null,
                    'notes' => $params['notes'] ?? ('Pengeluaran FEFO Batch ' . $batch->batch_number),
                    'user_id' => Auth::id(),
                ]);

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'expired_at' => $batch->expired_at?->format('Y-m-d'),
                    'qty' => $take,
                ];

                $remaining = round($remaining - $take, 4);
            }

            return $allocations;
        });
    }

    public function transferStock(StockBatch $sourceBatch, int $targetWarehouseId, float $quantity, ?string $notes = null): StockBatch
    {
        return DB::transaction(function () use ($sourceBatch, $targetWarehouseId, $quantity, $notes) {
            if ($quantity <= 0 || $quantity > (float) $sourceBatch->current_qty) {
                throw new \InvalidArgumentException('Jumlah mutasi melebihi stok batch tersedia.');
            }

            $ref = $this->docNumber->next('MOV');
            $itemId = $sourceBatch->item_type === 'product' ? $sourceBatch->product_id : $sourceBatch->material_id;

            $sourceBatch->current_qty = round((float) $sourceBatch->current_qty - $quantity, 2);
            if ($sourceBatch->current_qty <= 0) {
                $sourceBatch->status = 'Habis';
            }
            $sourceBatch->save();

            StockMovement::create([
                'movement_number' => $ref,
                'movement_date' => now(),
                'item_type' => $sourceBatch->item_type,
                'product_id' => $sourceBatch->product_id,
                'material_id' => $sourceBatch->material_id,
                'warehouse_id' => $sourceBatch->warehouse_id,
                'stock_batch_id' => $sourceBatch->id,
                'direction' => 'OUT',
                'movement_type' => 'TRANSFER_OUT',
                'quantity' => $quantity,
                'unit_cost' => $sourceBatch->unit_cost,
                'balance_after' => $this->currentTotalQty($sourceBatch->item_type, $itemId, $sourceBatch->warehouse_id),
                'reference_type' => 'TRANSFER',
                'reference_number' => $ref,
                'notes' => $notes ?? 'Mutasi antar gudang',
                'user_id' => Auth::id(),
            ]);

            $targetBatch = $this->addStock([
                'item_type' => $sourceBatch->item_type,
                'item_id' => $itemId,
                'warehouse_id' => $targetWarehouseId,
                'batch_number' => $sourceBatch->batch_number,
                'manufactured_at' => $sourceBatch->manufactured_at?->format('Y-m-d'),
                'expired_at' => $sourceBatch->expired_at?->format('Y-m-d'),
                'quantity' => $quantity,
                'unit_cost' => $sourceBatch->unit_cost,
                'source_type' => 'TRANSFER',
                'source_ref' => $ref,
                'movement_type' => 'TRANSFER_IN',
                'notes' => $notes ?? 'Terima mutasi dari gudang lain',
            ]);

            ActivityLogger::log(
                'Inventori',
                'Mutasi Stok',
                "Mutasi {$quantity} unit {$sourceBatch->item_name} (Batch {$sourceBatch->batch_number}) ke gudang tujuan.",
                $ref
            );

            return $targetBatch;
        });
    }

    public function recordStockOpname(int $warehouseId, array $adjustments, ?string $notes = null): StockOpname
    {
        return DB::transaction(function () use ($warehouseId, $adjustments, $notes) {
            $opnameNumber = $this->docNumber->next('OPN');

            $opname = StockOpname::create([
                'opname_number' => $opnameNumber,
                'opname_date' => now()->toDateString(),
                'warehouse_id' => $warehouseId,
                'status' => 'Selesai',
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);

            foreach ($adjustments as $row) {
                $batch = StockBatch::findOrFail($row['stock_batch_id']);
                $systemQty = (float) $batch->current_qty;
                $physicalQty = (float) $row['physical_qty'];
                $diff = round($physicalQty - $systemQty, 2);

                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'stock_batch_id' => $batch->id,
                    'item_type' => $batch->item_type,
                    'product_id' => $batch->product_id,
                    'material_id' => $batch->material_id,
                    'system_qty' => $systemQty,
                    'physical_qty' => $physicalQty,
                    'difference_qty' => $diff,
                    'notes' => $row['notes'] ?? null,
                ]);

                if (abs($diff) > 0.0001) {
                    $batch->current_qty = $physicalQty;
                    $batch->status = $physicalQty > 0 ? 'Tersedia' : 'Habis';
                    $batch->save();

                    $itemId = $batch->item_type === 'product' ? $batch->product_id : $batch->material_id;
                    StockMovement::create([
                        'movement_number' => $this->docNumber->next('MOV'),
                        'movement_date' => now(),
                        'item_type' => $batch->item_type,
                        'product_id' => $batch->product_id,
                        'material_id' => $batch->material_id,
                        'warehouse_id' => $warehouseId,
                        'stock_batch_id' => $batch->id,
                        'direction' => $diff > 0 ? 'IN' : 'OUT',
                        'movement_type' => 'OPNAME_ADJ',
                        'quantity' => abs($diff),
                        'unit_cost' => $batch->unit_cost,
                        'balance_after' => $this->currentTotalQty($batch->item_type, $itemId, $warehouseId),
                        'reference_type' => 'OPNAME',
                        'reference_number' => $opnameNumber,
                        'notes' => 'Penyesuaian Stock Opname: ' . ($row['notes'] ?? 'Selisih fisik'),
                        'user_id' => Auth::id(),
                    ]);
                }
            }

            ActivityLogger::log('Inventori', 'Stock Opname', "Stock opname {$opnameNumber} selesai dengan penyesuaian stok.", $opnameNumber);

            return $opname;
        });
    }

    public function currentTotalQty(string $itemType, int $itemId, ?int $warehouseId = null): float
    {
        $query = StockBatch::where('item_type', $itemType)
            ->where($itemType === 'product' ? 'product_id' : 'material_id', $itemId)
            ->where('status', 'Tersedia');

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return (float) $query->sum('current_qty');
    }
}
