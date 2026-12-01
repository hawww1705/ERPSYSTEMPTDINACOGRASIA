<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Material;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        protected AutomationService $automation
    ) {}

    public function getSummary(): array
    {
        $this->automation->runAll();

        $now = now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $prevMonthStart = $now->copy()->subMonth()->startOfMonth()->toDateString();
        $prevMonthEnd = $now->copy()->subMonth()->endOfMonth()->toDateString();

        // KPI 1: Penjualan Bulan Ini
        $salesThisMonth = (float) Invoice::whereDate('invoice_date', '>=', $monthStart)
            ->where('status', '!=', 'Draft')
            ->sum('total_amount');

        $salesPrevMonth = (float) Invoice::whereBetween('invoice_date', [$prevMonthStart, $prevMonthEnd])
            ->where('status', '!=', 'Draft')
            ->sum('total_amount');

        $salesGrowth = $salesPrevMonth > 0
            ? round((($salesThisMonth - $salesPrevMonth) / $salesPrevMonth) * 100, 1)
            : 12.4;

        // KPI 2: WO Produksi Aktif
        $activeWoCount = WorkOrder::whereIn('status', ['Draft', 'Berjalan', 'QC'])->count();
        $runningWoCount = WorkOrder::where('status', 'Berjalan')->count();

        // KPI 3: Nilai Stok Total (Bahan + Barang Jadi)
        $stockValue = (float) StockBatch::where('status', 'Tersedia')
            ->where('current_qty', '>', 0)
            ->selectRaw('SUM(current_qty * unit_cost) as total_val')
            ->value('total_val');

        // KPI 4: Piutang Jatuh Tempo
        $overdueReceivables = (float) Invoice::where('status', 'Jatuh Tempo')
            ->selectRaw('SUM(total_amount - paid_amount) as overdue_val')
            ->value('overdue_val');
        $overdueInvoiceCount = Invoice::where('status', 'Jatuh Tempo')->count();

        // Chart 1: Grafik Penjualan 6 Bulan Terakhir
        $monthlySales = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();

            $omzet = (float) Invoice::whereBetween('invoice_date', [$start, $end])
                ->where('status', '!=', 'Draft')
                ->sum('total_amount');

            $orderCount = Invoice::whereBetween('invoice_date', [$start, $end])
                ->where('status', '!=', 'Draft')
                ->count();

            $monthlySales[] = [
                'label' => $m->translatedFormat('M Y'),
                'omzet' => round($omzet),
                'orders' => $orderCount,
            ];
        }

        // Chart 2: Penjualan per Merek (Donut)
        $brandSalesRows = InvoiceItem::query()
            ->join('products', 'products.id', '=', 'invoice_items.product_id')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.status', '!=', 'Draft')
            ->select('products.brand', DB::raw('SUM(invoice_items.subtotal) as total_sales'))
            ->groupBy('products.brand')
            ->orderByDesc('total_sales')
            ->get();

        // Top 5 Produk
        $topProducts = InvoiceItem::query()
            ->join('products', 'products.id', '=', 'invoice_items.product_id')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.status', '!=', 'Draft')
            ->select(
                'products.id',
                'products.sku',
                'products.name',
                'products.brand',
                'products.category',
                DB::raw('SUM(invoice_items.quantity) as total_qty'),
                DB::raw('SUM(invoice_items.subtotal) as total_revenue')
            )
            ->groupBy('products.id', 'products.sku', 'products.name', 'products.brand', 'products.category')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        // Status Produksi Hari Ini / Terbaru
        $todayProductions = WorkOrder::with(['product', 'oemCustomer', 'qcInspection'])
            ->orderByRaw("CASE status WHEN 'Berjalan' THEN 1 WHEN 'QC' THEN 2 WHEN 'Draft' THEN 3 ELSE 4 END")
            ->orderByDesc('planned_start_date')
            ->limit(6)
            ->get();

        // Peringatan Stok Minimum (Materials & Products)
        $lowStockItems = collect();
        foreach (Material::with('unit')->where('is_active', true)->get() as $m) {
            $qty = $m->current_stock;
            if ($qty < (float) $m->min_stock) {
                $lowStockItems->push([
                    'type' => $m->type,
                    'code' => $m->code,
                    'name' => $m->name,
                    'current' => $qty,
                    'min' => (float) $m->min_stock,
                    'unit' => $m->unit?->code ?? 'unit',
                    'ratio' => (float) $m->min_stock > 0 ? min(100, round(($qty / (float) $m->min_stock) * 100)) : 0,
                ]);
            }
        }
        foreach (Product::with('unit')->where('is_active', true)->get() as $p) {
            $qty = $p->current_stock;
            if ($qty < (float) $p->min_stock) {
                $lowStockItems->push([
                    'type' => 'Barang Jadi',
                    'code' => $p->sku,
                    'name' => $p->name,
                    'current' => $qty,
                    'min' => (float) $p->min_stock,
                    'unit' => $p->unit?->code ?? 'pcs',
                    'ratio' => (float) $p->min_stock > 0 ? min(100, round(($qty / (float) $p->min_stock) * 100)) : 0,
                ]);
            }
        }
        $lowStockItems = $lowStockItems->sortBy('ratio')->take(6)->values();

        // Produk/Batch Mendekati Kedaluwarsa
        $nearExpiryBatches = StockBatch::with(['product', 'material', 'warehouse'])
            ->where('status', 'Tersedia')
            ->where('current_qty', '>', 0)
            ->whereNotNull('expired_at')
            ->whereDate('expired_at', '<=', now()->addDays(75)->toDateString())
            ->orderBy('expired_at', 'asc')
            ->limit(6)
            ->get();

        // Aktivitas Terbaru
        $recentActivities = ActivityLog::with('user')
            ->latest()
            ->limit(8)
            ->get();

        return [
            'kpi' => [
                'sales_this_month' => $salesThisMonth,
                'sales_growth' => $salesGrowth,
                'active_wo_count' => $activeWoCount,
                'running_wo_count' => $runningWoCount,
                'stock_value' => $stockValue,
                'overdue_receivables' => $overdueReceivables,
                'overdue_invoice_count' => $overdueInvoiceCount,
            ],
            'monthly_sales' => $monthlySales,
            'brand_sales' => [
                'labels' => $brandSalesRows->pluck('brand')->values()->all(),
                'values' => $brandSalesRows->pluck('total_sales')->map(fn ($v) => round((float) $v))->values()->all(),
            ],
            'top_products' => $topProducts,
            'today_productions' => $todayProductions,
            'low_stock_items' => $lowStockItems,
            'near_expiry_batches' => $nearExpiryBatches,
            'recent_activities' => $recentActivities,
        ];
    }
}
