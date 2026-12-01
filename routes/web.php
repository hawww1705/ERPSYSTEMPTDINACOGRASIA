<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BomController;
use App\Http\Controllers\CrudController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\QualityControlController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    // 1. Dashboard & Global Utilities
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/search', [DashboardController::class, 'globalSearch'])->name('global.search');
    Route::post('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [DashboardController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    // 2. Master Data & Generic Config-Driven CRUD
    // (products, materials, suppliers, customers, warehouses, units, purchase-requests, employees)
    Route::prefix('master/{resource}')->name('crud.')->group(function () {
        Route::get('/', [CrudController::class, 'index'])->name('index');
        Route::get('/create', [CrudController::class, 'create'])->name('create');
        Route::post('/', [CrudController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [CrudController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CrudController::class, 'update'])->name('update');
        Route::delete('/{id}', [CrudController::class, 'destroy'])->name('destroy');
    });

    // 3. Formula / BOM
    Route::resource('bom', BomController::class);

    // 4. Pembelian (PO, GRN, Hutang Supplier)
    Route::prefix('purchasing')->name('purchasing.')->group(function () {
        Route::get('/', [PurchasingController::class, 'index'])->name('index');
        Route::post('/po', [PurchasingController::class, 'storePo'])->name('po.store');
        Route::get('/po/{purchaseOrder}/receive', [PurchasingController::class, 'showReceive'])->name('po.receive');
        Route::post('/po/{purchaseOrder}/receive', [PurchasingController::class, 'storeGrn'])->name('grn.store');
        Route::get('/payables', [PurchasingController::class, 'payables'])->name('payables');
        Route::post('/payables/{payable}/pay', [PurchasingController::class, 'payPayable'])->name('payables.pay');
    });

    // 5. Inventori (FEFO Batch, Mutasi, Opname, Kartu Stok)
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/movements', [InventoryController::class, 'movements'])->name('movements');
        Route::post('/transfer', [InventoryController::class, 'storeTransfer'])->name('transfer');
        Route::post('/opname', [InventoryController::class, 'storeOpname'])->name('opname');
        Route::get('/stock-card', [InventoryController::class, 'stockCard'])->name('stock-card');
    });

    // 6. Produksi (Rencana, Work Order BOM, OEM, 1-Klik Status)
    Route::prefix('production')->name('production.')->group(function () {
        Route::get('/', [ProductionController::class, 'index'])->name('index');
        Route::post('/plans', [ProductionController::class, 'storePlan'])->name('plans.store');
        Route::post('/work-orders', [ProductionController::class, 'storeWorkOrder'])->name('wo.store');
        Route::get('/work-orders/{workOrder}', [ProductionController::class, 'show'])->name('show');
        Route::post('/work-orders/{workOrder}/transition', [ProductionController::class, 'transition'])->name('wo.transition');
    });

    // 7. Quality Control
    Route::prefix('qc')->name('qc.')->group(function () {
        Route::get('/', [QualityControlController::class, 'index'])->name('index');
        Route::post('/', [QualityControlController::class, 'store'])->name('store');
        Route::put('/{inspection}', [QualityControlController::class, 'update'])->name('update');
    });

    // 8. Penjualan (Penawaran, SO, Surat Jalan FEFO, Invoice PPN 11% + PDF, Piutang, Retur)
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/quotations', [SalesController::class, 'quotations'])->name('quotations');
        Route::post('/quotations', [SalesController::class, 'storeQuotation'])->name('quotations.store');
        Route::post('/quotations/{quotation}/convert', [SalesController::class, 'convertQuotation'])->name('quotations.convert');

        Route::get('/orders', [SalesController::class, 'orders'])->name('orders');
        Route::post('/orders', [SalesController::class, 'storeOrder'])->name('orders.store');

        Route::get('/deliveries', [SalesController::class, 'deliveries'])->name('deliveries');
        Route::post('/orders/{salesOrder}/deliver', [SalesController::class, 'storeDelivery'])->name('deliveries.store');
        Route::post('/deliveries/{deliveryOrder}/invoice', [SalesController::class, 'createInvoiceFromDo'])->name('deliveries.invoice');

        Route::get('/invoices', [SalesController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{invoice}', [SalesController::class, 'showInvoice'])->name('invoices.show');
        Route::get('/invoices/{invoice}/pdf', [SalesController::class, 'pdfInvoice'])->name('invoices.pdf');
        Route::post('/invoices/{invoice}/pay', [SalesController::class, 'payInvoice'])->name('invoices.pay');

        Route::get('/returns', [SalesController::class, 'returns'])->name('returns');
        Route::post('/returns', [SalesController::class, 'storeReturn'])->name('returns.store');
    });

    // 9. Keuangan Ringan
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/cash-bank', [FinanceController::class, 'cashBank'])->name('cash-bank');
        Route::post('/transactions', [FinanceController::class, 'storeTransaction'])->name('transactions.store');
        Route::get('/ledger', [FinanceController::class, 'ledger'])->name('ledger');
        Route::post('/journals', [FinanceController::class, 'storeJournal'])->name('journals.store');
    });

    // 10. HR Ringan (Karyawan via /master/employees, Absensi di sini)
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/attendances', [HrController::class, 'attendances'])->name('attendances');
        Route::post('/attendances', [HrController::class, 'storeAttendance'])->name('attendances.store');
    });

    // 11. Laporan Bisnis (PDF & Excel)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/pdf', [ReportController::class, 'exportPdf'])->name('pdf');
        Route::get('/excel', [ReportController::class, 'exportExcel'])->name('excel');
    });

    // 12. Pengaturan
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/users', [SettingController::class, 'users'])->name('users');
        Route::post('/users', [SettingController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [SettingController::class, 'updateUserRole'])->name('users.update');

        Route::get('/company', [SettingController::class, 'company'])->name('company');
        Route::put('/company', [SettingController::class, 'updateCompany'])->name('company.update');
        Route::put('/sequences/{sequence}', [SettingController::class, 'updateSequence'])->name('sequences.update');

        Route::get('/activity-logs', [SettingController::class, 'activityLogs'])->name('activity-logs');
    });
});
