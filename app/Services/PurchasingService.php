<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchasingService
{
    public function __construct(
        protected DocumentNumberService $docNumber,
        protected InventoryService $inventory,
        protected FinanceService $finance,
        protected AutomationService $automation
    ) {}

    public function createPurchaseOrder(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $poNumber = $this->docNumber->next('PO');
            $po = PurchaseOrder::create([
                'po_number' => $poNumber,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_date' => $data['expected_date'] ?? now()->addDays(7)->toDateString(),
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'status' => $data['status'] ?? 'Dikirim',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $subtotal = 0;
            foreach ($data['items'] as $row) {
                if (empty($row['material_id']) || (float) ($row['quantity'] ?? 0) <= 0) {
                    continue;
                }
                $material = Material::findOrFail($row['material_id']);
                $qty = (float) $row['quantity'];
                $unitPrice = isset($row['unit_price']) && $row['unit_price'] !== ''
                    ? (float) $row['unit_price']
                    : (float) $material->unit_cost;
                $lineSubtotal = round($qty * $unitPrice, 2);
                $subtotal += $lineSubtotal;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'material_id' => $material->id,
                    'quantity' => $qty,
                    'received_qty' => 0,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ]);
            }

            $tax = round($subtotal * 0.11, 2);
            $po->update([
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $subtotal + $tax,
            ]);

            ActivityLogger::log('Pembelian', 'Buat PO', "Purchase Order {$poNumber} dibuat senilai Rp " . number_format($po->total_amount, 0, ',', '.'), $poNumber);

            return $po->fresh(['supplier', 'warehouse', 'items.material']);
        });
    }

    /**
     * Automasi GRN: menambah stok bahan baku/kemasan (batch + kartu stok) dan otomatis membuat Hutang Supplier + Jurnal.
     */
    public function receiveGoods(PurchaseOrder $po, array $data): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $data) {
            $po->load(['items.material', 'supplier']);
            $grnNumber = $this->docNumber->next('GRN');
            $receiptDate = $data['receipt_date'] ?? now()->toDateString();

            $grn = GoodsReceipt::create([
                'grn_number' => $grnNumber,
                'receipt_date' => $receiptDate,
                'purchase_order_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'warehouse_id' => $data['warehouse_id'] ?? $po->warehouse_id,
                'delivery_note_ref' => $data['delivery_note_ref'] ?? ('SJ-SUP-' . now()->format('mdHis')),
                'status' => 'Diterima',
                'notes' => $data['notes'] ?? null,
                'received_by' => Auth::id(),
            ]);

            $subtotalReceived = 0;

            foreach ($data['items'] as $row) {
                $recvQty = (float) ($row['received_qty'] ?? 0);
                if ($recvQty <= 0) {
                    continue;
                }

                $poItem = PurchaseOrderItem::findOrFail($row['purchase_order_item_id']);
                $material = $poItem->material;
                $batchNo = ! empty($row['batch_number'])
                    ? $row['batch_number']
                    : ('MAT-' . now()->format('ymd') . '-' . str_pad((string) rand(100, 999), 3, '0', STR_PAD_LEFT));
                $expiredAt = ! empty($row['expired_at'])
                    ? $row['expired_at']
                    : now()->addMonths($material->shelf_life_months ?: 18)->toDateString();

                GoodsReceiptItem::create([
                    'goods_receipt_id' => $grn->id,
                    'purchase_order_item_id' => $poItem->id,
                    'material_id' => $material->id,
                    'received_qty' => $recvQty,
                    'unit_price' => $poItem->unit_price,
                    'batch_number' => $batchNo,
                    'expired_at' => $expiredAt,
                ]);

                $poItem->received_qty = (float) $poItem->received_qty + $recvQty;
                $poItem->save();

                // Update latest unit cost on material
                $material->update(['unit_cost' => $poItem->unit_price]);

                // 1. Add stock batch + stock movement
                $this->inventory->addStock([
                    'item_type' => 'material',
                    'item_id' => $material->id,
                    'warehouse_id' => $grn->warehouse_id,
                    'batch_number' => $batchNo,
                    'manufactured_at' => $receiptDate,
                    'expired_at' => $expiredAt,
                    'quantity' => $recvQty,
                    'unit_cost' => $poItem->unit_price,
                    'source_type' => 'GRN',
                    'source_ref' => $grnNumber,
                    'movement_type' => 'IN_GRN',
                    'notes' => "Penerimaan PO {$po->po_number} ({$grnNumber})",
                ]);

                $subtotalReceived += round($recvQty * (float) $poItem->unit_price, 2);
            }

            $tax = round($subtotalReceived * 0.11, 2);
            $grandTotal = $subtotalReceived + $tax;
            $grn->update(['total_amount' => $grandTotal]);

            // Update PO status
            $po->refresh()->load('items');
            $allReceived = $po->items->every(fn ($i) => (float) $i->received_qty >= (float) $i->quantity);
            $po->update(['status' => $allReceived ? 'Diterima' : 'Diterima Sebagian']);

            // 2. Automatically create Supplier Payable (Hutang Supplier)
            $supplier = $po->supplier ?? Supplier::find($po->supplier_id);
            $terms = $supplier?->payment_terms ?? 30;
            $payableNumber = $this->docNumber->next('AP');

            SupplierPayable::create([
                'payable_number' => $payableNumber,
                'supplier_id' => $po->supplier_id,
                'goods_receipt_id' => $grn->id,
                'purchase_order_id' => $po->id,
                'invoice_ref' => $grn->delivery_note_ref,
                'issue_date' => $receiptDate,
                'due_date' => \Carbon\Carbon::parse($receiptDate)->addDays($terms)->toDateString(),
                'total_amount' => $grandTotal,
                'paid_amount' => 0,
                'status' => 'Belum Lunas',
                'notes' => "Otomatis dari penerimaan {$grnNumber} / {$po->po_number}",
            ]);

            // 3. Post Journal Entry (Dr Persediaan + Dr PPN Masukan / Cr Hutang Usaha)
            $this->finance->postJournal(
                $receiptDate,
                "Penerimaan Bahan {$grnNumber} dari {$supplier?->name}",
                $grnNumber,
                [
                    ['account_code' => '1140', 'account_name' => 'Persediaan Bahan Baku & Kemasan', 'account_type' => 'Aset', 'debit' => $subtotalReceived, 'credit' => 0],
                    ['account_code' => '1150', 'account_name' => 'PPN Masukan (11%)', 'account_type' => 'Aset', 'debit' => $tax, 'credit' => 0],
                    ['account_code' => '2110', 'account_name' => 'Hutang Usaha Supplier', 'account_type' => 'Kewajiban', 'debit' => 0, 'credit' => $grandTotal],
                ]
            );

            ActivityLogger::log(
                'Pembelian',
                'Terima Barang (GRN)',
                "GRN {$grnNumber} diterima untuk {$po->po_number}. Stok bahan bertambah & hutang {$payableNumber} tercatat otomatis.",
                $grnNumber
            );

            $this->automation->syncNotifications();

            return $grn;
        });
    }

    public function payPayable(SupplierPayable $payable, array $data): SupplierPayable
    {
        return DB::transaction(function () use ($payable, $data) {
            $amount = min((float) $data['amount'], $payable->remaining_amount);
            if ($amount <= 0) {
                throw new \InvalidArgumentException('Nominal pembayaran tidak valid.');
            }

            $payable->paid_amount = round((float) $payable->paid_amount + $amount, 2);
            $payable->status = $payable->paid_amount >= (float) $payable->total_amount ? 'Lunas' : 'Dibayar Sebagian';
            $payable->save();

            $this->finance->recordCashTransaction([
                'bank_account_id' => $data['bank_account_id'],
                'transaction_date' => $data['payment_date'] ?? now()->toDateString(),
                'type' => 'Pembayaran',
                'category' => 'Pembayaran Hutang',
                'amount' => $amount,
                'reference_type' => 'SupplierPayable',
                'reference_id' => $payable->id,
                'reference_number' => $payable->payable_number,
                'description' => "Pembayaran hutang {$payable->payable_number} ke {$payable->supplier?->name}",
            ]);

            ActivityLogger::log('Pembelian', 'Bayar Hutang', "Pembayaran Rp " . number_format($amount, 0, ',', '.') . " untuk {$payable->payable_number}.", $payable->payable_number);

            return $payable;
        });
    }
}
