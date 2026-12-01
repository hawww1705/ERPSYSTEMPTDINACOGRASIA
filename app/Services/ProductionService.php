<?php

namespace App\Services;

use App\Models\Bom;
use App\Models\Product;
use App\Models\QcInspection;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    public function __construct(
        protected DocumentNumberService $docNumber,
        protected InventoryService $inventory,
        protected FinanceService $finance,
        protected AutomationService $automation
    ) {}

    public function createWorkOrder(array $data): WorkOrder
    {
        return DB::transaction(function () use ($data) {
            $product = Product::with('activeBom.items.material')->findOrFail($data['product_id']);
            $bom = ! empty($data['bom_id'])
                ? Bom::with('items.material')->find($data['bom_id'])
                : $product->activeBom;

            $plannedQty = (float) $data['planned_qty'];
            $woNumber = $this->docNumber->next('WO');
            $batchNumber = ! empty($data['batch_number']) ? $data['batch_number'] : $this->docNumber->next('BATCH');

            $hppPerUnit = $bom ? (float) $bom->hpp_per_unit : (float) $product->hpp_cost;

            $wo = WorkOrder::create([
                'wo_number' => $woNumber,
                'production_plan_id' => $data['production_plan_id'] ?? null,
                'product_id' => $product->id,
                'bom_id' => $bom?->id,
                'warehouse_material_id' => $data['warehouse_material_id'],
                'warehouse_finished_id' => $data['warehouse_finished_id'],
                'planned_qty' => $plannedQty,
                'good_qty' => 0,
                'reject_qty' => 0,
                'batch_number' => $batchNumber,
                'planned_start_date' => $data['planned_start_date'] ?? now()->toDateString(),
                'planned_end_date' => $data['planned_end_date'] ?? now()->addDays(2)->toDateString(),
                'status' => $data['status'] ?? 'Draft',
                'materials_consumed' => false,
                'is_oem' => (bool) ($data['is_oem'] ?? $product->is_oem),
                'oem_customer_id' => $data['oem_customer_id'] ?? $product->oem_customer_id,
                'oem_spec' => $data['oem_spec'] ?? null,
                'estimated_hpp_total' => round($hppPerUnit * $plannedQty, 2),
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            if ($bom) {
                $ratio = $plannedQty / max(1, (float) $bom->batch_yield);
                foreach ($bom->items as $item) {
                    WorkOrderMaterial::create([
                        'work_order_id' => $wo->id,
                        'material_id' => $item->material_id,
                        'planned_qty' => round((float) $item->quantity * $ratio, 4),
                        'actual_qty' => 0,
                        'unit_cost' => $item->unit_cost_snapshot ?: ($item->material?->unit_cost ?? 0),
                    ]);
                }
            }

            ActivityLogger::log(
                'Produksi',
                'Buat Work Order',
                "Work Order {$woNumber} (Batch {$batchNumber}) untuk {$product->name} sebanyak " . number_format($plannedQty, 0, ',', '.') . " unit.",
                $woNumber
            );

            return $wo->fresh(['product', 'bom', 'materials.material']);
        });
    }

    /**
     * Transisi 1-klik status Work Order: Draft -> Berjalan -> QC -> Selesai.
     * Ketika Selesai: otomatis kurangi bahan baku sesuai BOM & tambah stok barang jadi per batch.
     */
    public function transitionStatus(WorkOrder $wo, string $targetStatus, array $payload = []): WorkOrder
    {
        return DB::transaction(function () use ($wo, $targetStatus, $payload) {
            $wo->load(['product', 'bom', 'materials.material', 'productionPlan']);

            if ($targetStatus === 'QC') {
                // Auto-create QC inspection checklist for this batch if not exists
                if (! $wo->qcInspection()->exists()) {
                    QcInspection::create([
                        'qc_number' => $this->docNumber->next('QC'),
                        'work_order_id' => $wo->id,
                        'product_id' => $wo->product_id,
                        'batch_number' => $wo->batch_number,
                        'inspection_date' => now()->toDateString(),
                        'sample_size' => 12,
                        'aroma_pass' => true,
                        'aroma_note' => 'Menunggu pengecekan sampel',
                        'texture_pass' => true,
                        'texture_note' => 'Menunggu pengecekan sampel',
                        'weight_pass' => true,
                        'weight_measured' => $wo->product?->size_spec ?? '-',
                        'packaging_pass' => true,
                        'packaging_note' => 'Menunggu pengecekan segel & label',
                        'status' => 'Menunggu',
                        'inspector_name' => Auth::user()?->name ?? 'Tim QC',
                    ]);
                }
            }

            if ($targetStatus === 'Selesai' && $wo->status !== 'Selesai') {
                $goodQty = isset($payload['good_qty']) && $payload['good_qty'] !== ''
                    ? (float) $payload['good_qty']
                    : (float) $wo->planned_qty;
                $rejectQty = isset($payload['reject_qty']) && $payload['reject_qty'] !== ''
                    ? (float) $payload['reject_qty']
                    : 0.0;

                // 1. Consume raw materials & packaging automatically according to BOM
                $totalMaterialCost = 0;
                if (! $wo->materials_consumed) {
                    foreach ($wo->materials as $wom) {
                        $consumeQty = (float) $wom->planned_qty;
                        $this->inventory->deductStockFefo([
                            'item_type' => 'material',
                            'item_id' => $wom->material_id,
                            'warehouse_id' => $wo->warehouse_material_id,
                            'quantity' => $consumeQty,
                            'movement_type' => 'OUT_PRODUCTION',
                            'reference_type' => 'WorkOrder',
                            'reference_number' => $wo->wo_number,
                            'notes' => "Konsumsi otomatis BOM untuk {$wo->wo_number}",
                        ]);

                        $wom->actual_qty = $consumeQty;
                        $wom->save();
                        $totalMaterialCost += $consumeQty * (float) $wom->unit_cost;
                    }
                    $wo->materials_consumed = true;
                }

                // 2. Add finished goods batch to finished warehouse
                $unitHpp = $wo->bom ? (float) $wo->bom->hpp_per_unit : (float) ($wo->product?->hpp_cost ?? 0);
                $shelfLife = $wo->product?->shelf_life_months ?? 24;

                if ($goodQty > 0) {
                    $this->inventory->addStock([
                        'item_type' => 'product',
                        'item_id' => $wo->product_id,
                        'warehouse_id' => $wo->warehouse_finished_id,
                        'batch_number' => $wo->batch_number,
                        'manufactured_at' => now()->toDateString(),
                        'expired_at' => now()->addMonths($shelfLife)->toDateString(),
                        'quantity' => $goodQty,
                        'unit_cost' => $unitHpp,
                        'source_type' => 'WO',
                        'source_ref' => $wo->wo_number,
                        'movement_type' => 'IN_PRODUCTION',
                        'notes' => "Hasil produksi {$wo->wo_number} (Lolos: {$goodQty}, Reject: {$rejectQty})",
                    ]);
                }

                // Auto-mark pending QC as Lolos if user completed directly
                if ($qc = $wo->qcInspection) {
                    if ($qc->status === 'Menunggu') {
                        $qc->update([
                            'status' => 'Lolos',
                            'aroma_note' => 'Sesuai standar aroma formula',
                            'texture_note' => 'Halus, homogen & stabil',
                            'packaging_note' => 'Segel rapat, cetak batch jelas',
                            'summary_notes' => 'Lolos verifikasi akhir penyelesaian Work Order.',
                        ]);
                    }
                }

                $wo->good_qty = $goodQty;
                $wo->reject_qty = $rejectQty;
                $wo->actual_completed_at = now();
                $wo->estimated_hpp_total = round($goodQty * $unitHpp, 2);

                // Update linked Production Plan
                if ($wo->productionPlan) {
                    $plan = $wo->productionPlan;
                    $plan->produced_qty = (float) $plan->produced_qty + $goodQty;
                    $plan->status = $plan->produced_qty >= (float) $plan->target_qty ? 'Selesai' : 'Berjalan';
                    $plan->save();
                }

                // Post Production Journal Entry
                $finishedValue = round($goodQty * $unitHpp, 2);
                if ($finishedValue > 0) {
                    $this->finance->postJournal(
                        now()->toDateString(),
                        "Penyelesaian Produksi {$wo->wo_number} ({$wo->product?->name})",
                        $wo->wo_number,
                        [
                            ['account_code' => '1145', 'account_name' => 'Persediaan Barang Jadi', 'account_type' => 'Aset', 'debit' => $finishedValue, 'credit' => 0],
                            ['account_code' => '1140', 'account_name' => 'Persediaan Bahan Baku & Kemasan', 'account_type' => 'Aset', 'debit' => 0, 'credit' => min($finishedValue, round($totalMaterialCost ?: $finishedValue, 2))],
                            ...(round($finishedValue - min($finishedValue, round($totalMaterialCost ?: $finishedValue, 2)), 2) > 0 ? [[
                                'account_code' => '5120',
                                'account_name' => 'Alokasi Tenaga Kerja & Overhead Pabrik',
                                'account_type' => 'HPP',
                                'debit' => 0,
                                'credit' => round($finishedValue - min($finishedValue, round($totalMaterialCost ?: $finishedValue, 2)), 2),
                            ]] : []),
                        ]
                    );
                }
            }

            $wo->status = $targetStatus;
            $wo->save();

            ActivityLogger::log(
                'Produksi',
                'Ubah Status WO',
                "Work Order {$wo->wo_number} diperbarui ke status {$targetStatus}" . ($targetStatus === 'Selesai' ? " (Bahan BOM berkurang otomatis & {$wo->good_qty} barang jadi masuk batch {$wo->batch_number})." : '.'),
                $wo->wo_number
            );

            $this->automation->syncNotifications();

            return $wo->fresh(['product', 'bom', 'materials.material', 'qcInspection']);
        });
    }
}
