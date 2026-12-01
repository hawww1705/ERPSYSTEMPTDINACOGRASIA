<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesQuotation;
use App\Models\SalesQuotationItem;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesService
{
    public function __construct(
        protected DocumentNumberService $docNumber,
        protected InventoryService $inventory,
        protected FinanceService $finance,
        protected AutomationService $automation
    ) {}

    public function createQuotation(array $data): SalesQuotation
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::findOrFail($data['customer_id']);
            $qtNumber = $this->docNumber->next('QT');

            $quotation = SalesQuotation::create([
                'quotation_number' => $qtNumber,
                'quotation_date' => $data['quotation_date'] ?? now()->toDateString(),
                'valid_until' => $data['valid_until'] ?? now()->addDays(14)->toDateString(),
                'customer_id' => $customer->id,
                'channel' => $data['channel'] ?? $customer->channel,
                'status' => $data['status'] ?? 'Terkirim',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $subtotal = 0;
            foreach ($data['items'] as $row) {
                if (empty($row['product_id']) || (float) ($row['quantity'] ?? 0) <= 0) {
                    continue;
                }
                $product = Product::findOrFail($row['product_id']);
                $qty = (float) $row['quantity'];
                $price = isset($row['unit_price']) && $row['unit_price'] !== '' ? (float) $row['unit_price'] : (float) $product->selling_price;
                $disc = (float) ($row['discount_percent'] ?? 0);
                $lineSub = round($qty * $price * (1 - $disc / 100), 2);
                $subtotal += $lineSub;

                SalesQuotationItem::create([
                    'sales_quotation_id' => $quotation->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount_percent' => $disc,
                    'subtotal' => $lineSub,
                ]);
            }

            $tax = round($subtotal * 0.11, 2);
            $quotation->update([
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $subtotal + $tax,
            ]);

            ActivityLogger::log('Penjualan', 'Buat Penawaran', "Penawaran {$qtNumber} untuk {$customer->name} senilai Rp " . number_format($quotation->total_amount, 0, ',', '.'), $qtNumber);

            return $quotation;
        });
    }

    public function convertQuotationToOrder(SalesQuotation $quotation, int $warehouseId): SalesOrder
    {
        $quotation->load(['items', 'customer']);
        $items = $quotation->items->map(fn ($i) => [
            'product_id' => $i->product_id,
            'quantity' => $i->quantity,
            'unit_price' => round((float) $i->unit_price * (1 - (float) $i->discount_percent / 100), 2),
        ])->toArray();

        $so = $this->createSalesOrder([
            'customer_id' => $quotation->customer_id,
            'sales_quotation_id' => $quotation->id,
            'channel' => $quotation->channel,
            'warehouse_id' => $warehouseId,
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(3)->toDateString(),
            'notes' => "Konversi dari penawaran {$quotation->quotation_number}",
            'items' => $items,
        ]);

        $quotation->update(['status' => 'Dikonversi']);

        return $so;
    }

    public function createSalesOrder(array $data): SalesOrder
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::findOrFail($data['customer_id']);
            $taxRate = (float) CompanySetting::current()->default_tax_rate;
            $soNumber = $this->docNumber->next('SO');

            $so = SalesOrder::create([
                'so_number' => $soNumber,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'delivery_date' => $data['delivery_date'] ?? now()->addDays(3)->toDateString(),
                'customer_id' => $customer->id,
                'sales_quotation_id' => $data['sales_quotation_id'] ?? null,
                'channel' => $data['channel'] ?? $customer->channel,
                'marketplace_name' => $data['marketplace_name'] ?? ($customer->channel === 'Online' ? $customer->sub_channel : null),
                'warehouse_id' => $data['warehouse_id'],
                'tax_rate' => $taxRate,
                'status' => $data['status'] ?? 'Dikonfirmasi',
                'po_customer_ref' => $data['po_customer_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $subtotal = 0;
            foreach ($data['items'] as $row) {
                if (empty($row['product_id']) || (float) ($row['quantity'] ?? 0) <= 0) {
                    continue;
                }
                $product = Product::findOrFail($row['product_id']);
                $qty = (float) $row['quantity'];
                $price = isset($row['unit_price']) && $row['unit_price'] !== '' ? (float) $row['unit_price'] : (float) $product->selling_price;
                $lineSub = round($qty * $price, 2);
                $subtotal += $lineSub;

                SalesOrderItem::create([
                    'sales_order_id' => $so->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'delivered_qty' => 0,
                    'unit_price' => $price,
                    'hpp_snapshot' => $product->hpp_cost,
                    'subtotal' => $lineSub,
                ]);
            }

            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $so->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount,
            ]);

            ActivityLogger::log('Penjualan', 'Buat Sales Order', "Sales Order {$soNumber} ({$so->channel}) untuk {$customer->name} senilai Rp " . number_format($so->total_amount, 0, ',', '.'), $soNumber);

            return $so->fresh(['customer', 'items.product']);
        });
    }

    /**
     * Automasi Surat Jalan: mengurangi stok barang jadi secara otomatis dengan urutan FEFO.
     */
    public function createDeliveryOrder(SalesOrder $so, array $data = []): DeliveryOrder
    {
        return DB::transaction(function () use ($so, $data) {
            $so->load(['items.product', 'customer']);
            $doNumber = $this->docNumber->next('DO');

            $do = DeliveryOrder::create([
                'do_number' => $doNumber,
                'delivery_date' => $data['delivery_date'] ?? now()->toDateString(),
                'sales_order_id' => $so->id,
                'customer_id' => $so->customer_id,
                'warehouse_id' => $data['warehouse_id'] ?? $so->warehouse_id,
                'driver_name' => $data['driver_name'] ?? 'Budi Santoso (Armada Semarang)',
                'vehicle_number' => $data['vehicle_number'] ?? 'H 8421 DG',
                'status' => 'Dikirim',
                'stock_deducted' => true,
                'notes' => $data['notes'] ?? "Pengiriman pesanan {$so->so_number}",
                'created_by' => Auth::id(),
            ]);

            $totalCogs = 0;

            foreach ($so->items as $soItem) {
                $remainingToDeliver = max(0, (float) $soItem->quantity - (float) $soItem->delivered_qty);
                if ($remainingToDeliver <= 0) {
                    continue;
                }

                // Deduct stock strictly FEFO
                $allocations = $this->inventory->deductStockFefo([
                    'item_type' => 'product',
                    'item_id' => $soItem->product_id,
                    'warehouse_id' => $do->warehouse_id,
                    'quantity' => $remainingToDeliver,
                    'movement_type' => 'OUT_SALES',
                    'reference_type' => 'DeliveryOrder',
                    'reference_number' => $doNumber,
                    'notes' => "Pengiriman FEFO {$doNumber} untuk {$so->customer?->name}",
                ]);

                DeliveryOrderItem::create([
                    'delivery_order_id' => $do->id,
                    'sales_order_item_id' => $soItem->id,
                    'product_id' => $soItem->product_id,
                    'quantity' => $remainingToDeliver,
                    'batch_allocations' => $allocations,
                ]);

                $soItem->delivered_qty = (float) $soItem->delivered_qty + $remainingToDeliver;
                $soItem->save();

                $totalCogs += $remainingToDeliver * (float) ($soItem->hpp_snapshot ?: ($soItem->product?->hpp_cost ?? 0));
            }

            $so->update(['status' => 'Dikirim']);

            // Post COGS Journal
            if ($totalCogs > 0) {
                $this->finance->postJournal(
                    $do->delivery_date->format('Y-m-d'),
                    "HPP Pengiriman {$doNumber} ({$so->customer?->name})",
                    $doNumber,
                    [
                        ['account_code' => '5110', 'account_name' => 'Harga Pokok Penjualan (HPP)', 'account_type' => 'HPP', 'debit' => round($totalCogs, 2), 'credit' => 0],
                        ['account_code' => '1145', 'account_name' => 'Persediaan Barang Jadi', 'account_type' => 'Aset', 'debit' => 0, 'credit' => round($totalCogs, 2)],
                    ]
                );
            }

            ActivityLogger::log('Penjualan', 'Terbitkan Surat Jalan', "Surat Jalan {$doNumber} diterbitkan dari {$so->so_number}. Stok barang jadi otomatis dikurangi (FEFO).", $doNumber);

            $this->automation->syncNotifications();

            return $do->fresh(['items.product', 'customer', 'salesOrder']);
        });
    }

    /**
     * Automasi 1-Klik: Membuat Invoice dari Surat Jalan dengan PPN 11% otomatis & jurnal penjualan.
     */
    public function createInvoiceFromDelivery(DeliveryOrder $do): Invoice
    {
        return DB::transaction(function () use ($do) {
            if ($do->invoice()->exists()) {
                return $do->invoice;
            }

            $do->load(['items.product', 'items.salesOrderItem', 'customer', 'salesOrder']);
            $taxRate = (float) CompanySetting::current()->default_tax_rate;
            $invNumber = $this->docNumber->next('INV');
            $invoiceDate = now()->toDateString();
            $terms = $do->customer?->payment_terms ?? 30;
            $dueDate = now()->addDays($terms)->toDateString();

            $invoice = Invoice::create([
                'invoice_number' => $invNumber,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'customer_id' => $do->customer_id,
                'sales_order_id' => $do->sales_order_id,
                'delivery_order_id' => $do->id,
                'tax_rate' => $taxRate,
                'status' => 'Terkirim',
                'paid_amount' => 0,
                'notes' => "Dibuat otomatis 1-klik dari Surat Jalan {$do->do_number}",
                'created_by' => Auth::id(),
            ]);

            $subtotal = 0;
            foreach ($do->items as $doItem) {
                $unitPrice = (float) ($doItem->salesOrderItem?->unit_price ?? $doItem->product?->selling_price ?? 0);
                $lineSub = round((float) $doItem->quantity * $unitPrice, 2);
                $subtotal += $lineSub;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $doItem->product_id,
                    'description' => $doItem->product?->name ?? 'Produk',
                    'quantity' => $doItem->quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSub,
                ]);
            }

            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $totalAmount = $subtotal + $taxAmount;

            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            $do->update(['status' => 'Diterima']);
            $do->salesOrder?->update(['status' => 'Selesai']);

            // Post Sales Revenue Journal
            $this->finance->postJournal(
                $invoiceDate,
                "Penjualan Invoice {$invNumber} - {$do->customer?->name}",
                $invNumber,
                [
                    ['account_code' => '1120', 'account_name' => 'Piutang Usaha', 'account_type' => 'Aset', 'debit' => $totalAmount, 'credit' => 0],
                    ['account_code' => '4110', 'account_name' => 'Pendapatan Penjualan Produk', 'account_type' => 'Pendapatan', 'debit' => 0, 'credit' => $subtotal],
                    ['account_code' => '2120', 'account_name' => 'PPN Keluaran (11%)', 'account_type' => 'Kewajiban', 'debit' => 0, 'credit' => $taxAmount],
                ]
            );

            ActivityLogger::log('Penjualan', 'Buat Invoice (1-Klik)', "Invoice {$invNumber} dibuat otomatis dari {$do->do_number} (PPN 11% = Rp " . number_format($taxAmount, 0, ',', '.') . ", Total Rp " . number_format($totalAmount, 0, ',', '.') . ").", $invNumber);

            $this->automation->syncNotifications();

            return $invoice->fresh(['items.product', 'customer']);
        });
    }

    public function recordInvoicePayment(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $amount = min((float) $data['amount'], $invoice->remaining_amount);
            if ($amount <= 0) {
                throw new \InvalidArgumentException('Nominal pembayaran melebihi sisa piutang.');
            }

            $invoice->paid_amount = round((float) $invoice->paid_amount + $amount, 2);
            $invoice->status = $invoice->paid_amount >= (float) $invoice->total_amount ? 'Lunas' : 'Dibayar Sebagian';
            $invoice->save();

            $this->finance->recordCashTransaction([
                'bank_account_id' => $data['bank_account_id'],
                'transaction_date' => $data['payment_date'] ?? now()->toDateString(),
                'type' => 'Penerimaan',
                'category' => 'Pelunasan Piutang',
                'amount' => $amount,
                'reference_type' => 'Invoice',
                'reference_id' => $invoice->id,
                'reference_number' => $invoice->invoice_number,
                'description' => "Pelunasan piutang {$invoice->invoice_number} dari {$invoice->customer?->name}",
            ]);

            ActivityLogger::log('Penjualan', 'Terima Pembayaran', "Pembayaran piutang Rp " . number_format($amount, 0, ',', '.') . " untuk {$invoice->invoice_number} ({$invoice->status}).", $invoice->invoice_number);

            $this->automation->syncNotifications();

            return $invoice;
        });
    }

    public function createSalesReturn(array $data): SalesReturn
    {
        return DB::transaction(function () use ($data) {
            $product = Product::findOrFail($data['product_id']);
            $qty = (float) $data['quantity'];
            $refund = isset($data['refund_amount']) && $data['refund_amount'] !== ''
                ? (float) $data['refund_amount']
                : round($qty * (float) $product->selling_price, 2);

            $retNumber = $this->docNumber->next('RET');
            $ret = SalesReturn::create([
                'return_number' => $retNumber,
                'return_date' => $data['return_date'] ?? now()->toDateString(),
                'customer_id' => $data['customer_id'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'product_id' => $product->id,
                'quantity' => $qty,
                'refund_amount' => $refund,
                'reason' => $data['reason'],
                'condition' => $data['condition'] ?? 'Layak Jual',
                'status' => $data['status'] ?? 'Selesai',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($ret->condition === 'Layak Jual' && $ret->status === 'Selesai') {
                $warehouse = Warehouse::where('type', 'Barang Jadi')->first() ?? Warehouse::first();
                if ($warehouse) {
                    $this->inventory->addStock([
                        'item_type' => 'product',
                        'item_id' => $product->id,
                        'warehouse_id' => $warehouse->id,
                        'batch_number' => 'RET-' . now()->format('ymd') . '-' . $ret->id,
                        'manufactured_at' => now()->toDateString(),
                        'expired_at' => now()->addMonths(12)->toDateString(),
                        'quantity' => $qty,
                        'unit_cost' => $product->hpp_cost,
                        'source_type' => 'RETURN',
                        'source_ref' => $retNumber,
                        'movement_type' => 'RETURN_IN',
                        'notes' => "Retur barang layak jual ({$retNumber})",
                    ]);
                }
            }

            ActivityLogger::log('Penjualan', 'Retur Penjualan', "Retur {$retNumber}: {$qty} unit {$product->name} ({$ret->condition}).", $retNumber);

            return $ret;
        });
    }
}
