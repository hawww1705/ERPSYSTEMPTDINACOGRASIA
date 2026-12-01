<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\QcInspection;
use App\Models\SalesOrder;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\SupplierPayable;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('email', 'admin@dinacograsia.co.id')->firstOrFail();
    }

    public function test_login_page_and_authentication(): void
    {
        $this->get('/login')->assertOk()->assertSee('PT Dinaco Grasia');

        $this->post('/login', [
            'email' => 'admin@dinacograsia.co.id',
            'password' => 'dinaco123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_every_sidebar_route_returns_200_with_demo_data(): void
    {
        $routes = [
            '/dashboard',
            '/master/products',
            '/master/products/create',
            '/master/materials',
            '/master/suppliers',
            '/master/customers',
            '/master/warehouses',
            '/master/units',
            '/master/purchase-requests',
            '/master/employees',
            '/bom',
            '/bom/create',
            '/purchasing',
            '/purchasing/payables',
            '/inventory',
            '/inventory/movements',
            '/inventory/stock-card',
            '/production',
            '/qc',
            '/sales/quotations',
            '/sales/orders',
            '/sales/deliveries',
            '/sales/invoices',
            '/sales/returns',
            '/finance/cash-bank',
            '/finance/ledger',
            '/hr/attendances',
            '/reports',
            '/reports?type=stok',
            '/reports?type=produksi',
            '/reports?type=hpp',
            '/reports?type=ar_ap',
            '/settings/users',
            '/settings/company',
            '/settings/activity-logs',
        ];

        foreach ($routes as $uri) {
            $res = $this->actingAs($this->admin)->get($uri);
            $res->assertStatus(200, "Route {$uri} failed with status {$res->status()}");
        }

        // Global Ctrl+K search API
        $this->actingAs($this->admin)
            ->getJson('/api/search?q=Paquito')
            ->assertOk()
            ->assertJsonStructure(['items']);
    }

    public function test_purchasing_grn_automation_adds_stock_and_supplier_payable(): void
    {
        $openPo = PurchaseOrder::with('items')->where('status', 'Dikirim')->firstOrFail();
        $firstItem = $openPo->items->firstOrFail();

        $stockBefore = (float) StockBatch::where('item_type', 'material')
            ->where('material_id', $firstItem->material_id)
            ->sum('current_qty');
        $payablesBefore = SupplierPayable::count();

        $itemsPayload = $openPo->items->map(fn ($i) => [
            'purchase_order_item_id' => $i->id,
            'received_qty' => (float) $i->quantity,
            'batch_number' => 'LOT-TEST-' . $i->id,
            'expired_at' => now()->addMonths(18)->toDateString(),
        ])->all();

        $this->actingAs($this->admin)
            ->post(route('purchasing.grn.store', $openPo), [
                'receipt_date' => now()->toDateString(),
                'warehouse_id' => $openPo->warehouse_id,
                'delivery_note_ref' => 'SJ-TEST-001',
                'items' => $itemsPayload,
            ])
            ->assertRedirect(route('purchasing.index'));

        $openPo->refresh();
        $this->assertEquals('Diterima', $openPo->status);

        $stockAfter = (float) StockBatch::where('item_type', 'material')
            ->where('material_id', $firstItem->material_id)
            ->sum('current_qty');

        $this->assertEquals($stockBefore + (float) $firstItem->quantity, $stockAfter);
        $this->assertEquals($payablesBefore + 1, SupplierPayable::count());
    }

    public function test_production_work_order_completion_consumes_bom_and_adds_finished_batch(): void
    {
        $wo = WorkOrder::with('materials')->where('status', 'Draft')->firstOrFail();
        $firstMat = $wo->materials->firstOrFail();

        $matBefore = (float) StockBatch::where('item_type', 'material')
            ->where('material_id', $firstMat->material_id)
            ->sum('current_qty');

        // Draft -> Berjalan -> QC -> Selesai
        $this->actingAs($this->admin)->post(route('production.wo.transition', $wo), ['target_status' => 'Berjalan'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('production.wo.transition', $wo), ['target_status' => 'QC'])->assertRedirect();

        $this->assertTrue(QcInspection::where('work_order_id', $wo->id)->exists());

        $this->actingAs($this->admin)->post(route('production.wo.transition', $wo), [
            'target_status' => 'Selesai',
            'good_qty' => 980,
            'reject_qty' => 20,
        ])->assertRedirect();

        $wo->refresh();
        $this->assertEquals('Selesai', $wo->status);
        $this->assertTrue($wo->materials_consumed);
        $this->assertEquals(980.0, (float) $wo->good_qty);

        // Finished goods batch created with 980 qty
        $fgBatch = StockBatch::where('item_type', 'product')
            ->where('batch_number', $wo->batch_number)
            ->first();
        $this->assertNotNull($fgBatch);
        $this->assertEquals(980.0, (float) $fgBatch->current_qty);

        // Material stock reduced via BOM consumption
        $matAfter = (float) StockBatch::where('item_type', 'material')
            ->where('material_id', $firstMat->material_id)
            ->sum('current_qty');
        $this->assertLessThan($matBefore, $matAfter);
        $this->assertTrue(StockMovement::where('movement_type', 'OUT_PRODUCTION')->where('reference_number', $wo->wo_number)->exists());
    }

    public function test_sales_fefo_delivery_one_click_invoice_ppn_pdf_and_payment(): void
    {
        $so = SalesOrder::with('items')->where('status', 'Dikonfirmasi')->firstOrFail();
        $firstItem = $so->items->firstOrFail();

        // Check oldest FEFO batch before delivery
        $oldestBatch = StockBatch::where('item_type', 'product')
            ->where('product_id', $firstItem->product_id)
            ->where('status', 'Tersedia')
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at', 'asc')
            ->firstOrFail();
        $oldestQtyBefore = (float) $oldestBatch->current_qty;

        // 1. Issue Delivery Order (FEFO stock deduction)
        $this->actingAs($this->admin)
            ->post(route('sales.deliveries.store', $so))
            ->assertRedirect(route('sales.deliveries'));

        $oldestBatch->refresh();
        $this->assertLessThan($oldestQtyBefore, (float) $oldestBatch->current_qty);

        $do = DeliveryOrder::where('sales_order_id', $so->id)->latest()->firstOrFail();
        $this->assertTrue($do->stock_deducted);

        // 2. 1-Click Create Invoice from Surat Jalan
        $this->actingAs($this->admin)
            ->post(route('sales.deliveries.invoice', $do))
            ->assertRedirect();

        $invoice = Invoice::where('delivery_order_id', $do->id)->firstOrFail();
        $expectedTax = round((float) $invoice->subtotal * 0.11, 2);
        $this->assertEquals($expectedTax, (float) $invoice->tax_amount);
        $this->assertEquals(round((float) $invoice->subtotal + $expectedTax, 2), (float) $invoice->total_amount);

        // 3. Invoice PDF Print
        $pdfRes = $this->actingAs($this->admin)->get(route('sales.invoices.pdf', $invoice));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // 4. Record Payment -> Bank Balance increases & Invoice Lunas
        $bank = BankAccount::firstOrFail();
        $balBefore = (float) $bank->balance;

        $this->actingAs($this->admin)
            ->post(route('sales.invoices.pay', $invoice), [
                'amount' => (float) $invoice->total_amount,
                'bank_account_id' => $bank->id,
                'payment_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $invoice->refresh();
        $bank->refresh();
        $this->assertEquals('Lunas', $invoice->status);
        $this->assertEquals(round($balBefore + (float) $invoice->total_amount, 2), (float) $bank->balance);
    }

    public function test_reports_pdf_and_excel_export_and_generic_crud(): void
    {
        // PDF Export
        $pdf = $this->actingAs($this->admin)->get('/reports/pdf?type=penjualan');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

        // Excel Export
        $xls = $this->actingAs($this->admin)->get('/reports/excel?type=penjualan');
        $xls->assertOk();

        // Generic Config-Driven CRUD (Create Product)
        $unit = Unit::firstOrFail();
        $this->actingAs($this->admin)->post('/master/products', [
            'sku' => 'PAQ-TEST-999',
            'name' => 'Paquito Serum Mist Sakura 100ml',
            'brand' => 'Paquito',
            'category' => 'Body Care',
            'aroma_variant' => 'Sakura Bloom',
            'size_spec' => '100 ml',
            'unit_id' => $unit->id,
            'selling_price' => 42000,
            'hpp_cost' => 21000,
            'min_stock' => 150,
            'shelf_life_months' => 24,
            'is_active' => 1,
        ])->assertRedirect('/master/products');

        $this->assertTrue(Product::where('sku', 'PAQ-TEST-999')->exists());
    }
}
