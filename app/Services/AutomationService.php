<?php

namespace App\Services;

use App\Models\ErpNotification;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\SupplierPayable;

class AutomationService
{
    public function runAll(): void
    {
        $this->syncOverdueInvoices();
        $this->syncNotifications();
    }

    public function syncOverdueInvoices(): int
    {
        $today = now()->toDateString();

        $updatedInvoices = Invoice::whereIn('status', ['Terkirim', 'Dibayar Sebagian'])
            ->whereDate('due_date', '<', $today)
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->update(['status' => 'Jatuh Tempo']);

        SupplierPayable::whereIn('status', ['Belum Lunas', 'Dibayar Sebagian'])
            ->whereDate('due_date', '<', $today)
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->update(['status' => 'Jatuh Tempo']);

        return $updatedInvoices;
    }

    public function syncNotifications(): void
    {
        $activeKeys = [];

        // 1. Low stock materials
        $materials = Material::with('unit')->where('is_active', true)->get();
        foreach ($materials as $mat) {
            $qty = (float) StockBatch::where('item_type', 'material')
                ->where('material_id', $mat->id)
                ->where('status', 'Tersedia')
                ->sum('current_qty');

            if ($qty < (float) $mat->min_stock) {
                $key = 'low_stock_material_' . $mat->id;
                $activeKeys[] = $key;
                ErpNotification::updateOrCreate(
                    ['unique_key' => $key],
                    [
                        'type' => 'low_stock',
                        'severity' => 'warning',
                        'title' => 'Stok Bahan Menipis: ' . $mat->name,
                        'message' => sprintf(
                            'Stok tersisa %s %s (minimum %s %s). Segera buat Permintaan/PO Pembelian.',
                            number_format($qty, 0, ',', '.'),
                            $mat->unit?->code ?? 'unit',
                            number_format((float) $mat->min_stock, 0, ',', '.'),
                            $mat->unit?->code ?? 'unit'
                        ),
                        'link' => '/inventory?tab=material&low_stock=1',
                    ]
                );
            }
        }

        // 2. Low stock products
        $products = Product::with('unit')->where('is_active', true)->get();
        foreach ($products as $prod) {
            $qty = (float) StockBatch::where('item_type', 'product')
                ->where('product_id', $prod->id)
                ->where('status', 'Tersedia')
                ->sum('current_qty');

            if ($qty < (float) $prod->min_stock) {
                $key = 'low_stock_product_' . $prod->id;
                $activeKeys[] = $key;
                ErpNotification::updateOrCreate(
                    ['unique_key' => $key],
                    [
                        'type' => 'low_stock',
                        'severity' => 'warning',
                        'title' => 'Stok Produk Rendah: ' . $prod->name,
                        'message' => sprintf(
                            'Stok barang jadi tersisa %s %s (batas minimum %s %s). Pertimbangkan jadwal Work Order.',
                            number_format($qty, 0, ',', '.'),
                            $prod->unit?->code ?? 'pcs',
                            number_format((float) $prod->min_stock, 0, ',', '.'),
                            $prod->unit?->code ?? 'pcs'
                        ),
                        'link' => '/inventory?tab=product&low_stock=1',
                    ]
                );
            }
        }

        // 3. Near expiry batches (<= 60 days)
        $nearExpiryBatches = StockBatch::with(['product', 'material'])
            ->where('status', 'Tersedia')
            ->where('current_qty', '>', 0)
            ->whereNotNull('expired_at')
            ->whereDate('expired_at', '<=', now()->addDays(60)->toDateString())
            ->get();

        foreach ($nearExpiryBatches as $batch) {
            $days = $batch->days_to_expiry;
            $key = 'near_expiry_batch_' . $batch->id;
            $activeKeys[] = $key;
            $isExpired = $days !== null && $days < 0;

            ErpNotification::updateOrCreate(
                ['unique_key' => $key],
                [
                    'type' => 'near_expiry',
                    'severity' => $isExpired || ($days !== null && $days <= 20) ? 'danger' : 'warning',
                    'title' => ($isExpired ? 'Batch Kedaluwarsa: ' : 'Mendekati Kedaluwarsa: ') . $batch->batch_number,
                    'message' => sprintf(
                        '%s (%s unit) — ED %s (%s). Prioritaskan pengeluaran FEFO.',
                        $batch->item_name,
                        number_format((float) $batch->current_qty, 0, ',', '.'),
                        $batch->expired_at?->format('d M Y'),
                        $isExpired ? 'Lewat ' . abs($days) . ' hari' : $days . ' hari lagi'
                    ),
                    'link' => '/inventory?filter=near_expiry',
                ]
            );
        }

        // 4. Overdue invoices
        $overdueInvoices = Invoice::with('customer')
            ->where('status', 'Jatuh Tempo')
            ->get();

        foreach ($overdueInvoices as $inv) {
            $key = 'overdue_invoice_' . $inv->id;
            $activeKeys[] = $key;
            $daysLate = (int) $inv->due_date->diffInDays(now());
            ErpNotification::updateOrCreate(
                ['unique_key' => $key],
                [
                    'type' => 'overdue_invoice',
                    'severity' => 'danger',
                    'title' => 'Invoice Jatuh Tempo: ' . $inv->invoice_number,
                    'message' => sprintf(
                        '%s — sisa tagihan Rp %s (terlambat %d hari).',
                        $inv->customer?->name ?? '-',
                        number_format($inv->remaining_amount, 0, ',', '.'),
                        $daysLate
                    ),
                    'link' => '/sales/invoices?status=Jatuh+Tempo',
                ]
            );
        }

        // Clean resolved auto-notifications
        ErpNotification::whereIn('type', ['low_stock', 'near_expiry', 'overdue_invoice'])
            ->whereNotIn('unique_key', $activeKeys)
            ->delete();
    }
}
