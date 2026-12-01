<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ErpNotification;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\Product;
use App\Models\WorkOrder;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function index(): View
    {
        $summary = $this->dashboardService->getSummary();

        return view('dashboard.index', compact('summary'));
    }

    public function globalSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $items = [];

        Product::where('name', 'like', "%{$q}%")
            ->orWhere('sku', 'like', "%{$q}%")
            ->orWhere('brand', 'like', "%{$q}%")
            ->limit(4)->get()
            ->each(function ($p) use (&$items) {
                $items[] = [
                    'title' => $p->name,
                    'subtitle' => "{$p->sku} • {$p->brand} • Rp " . number_format((float) $p->selling_price, 0, ',', '.'),
                    'url' => route('crud.edit', ['resource' => 'products', 'id' => $p->id]),
                    'badge' => 'Produk',
                    'icon' => 'sparkles',
                ];
            });

        Material::where('name', 'like', "%{$q}%")
            ->orWhere('code', 'like', "%{$q}%")
            ->limit(3)->get()
            ->each(function ($m) use (&$items) {
                $items[] = [
                    'title' => $m->name,
                    'subtitle' => "{$m->code} • {$m->type}",
                    'url' => route('crud.edit', ['resource' => 'materials', 'id' => $m->id]),
                    'badge' => 'Bahan',
                    'icon' => 'flask-round',
                ];
            });

        Customer::where('name', 'like', "%{$q}%")
            ->orWhere('code', 'like', "%{$q}%")
            ->limit(3)->get()
            ->each(function ($c) use (&$items) {
                $items[] = [
                    'title' => $c->name,
                    'subtitle' => "{$c->channel} • {$c->city}",
                    'url' => route('crud.edit', ['resource' => 'customers', 'id' => $c->id]),
                    'badge' => 'Pelanggan',
                    'icon' => 'building-2',
                ];
            });

        WorkOrder::with('product')
            ->where('wo_number', 'like', "%{$q}%")
            ->orWhere('batch_number', 'like', "%{$q}%")
            ->limit(3)->get()
            ->each(function ($wo) use (&$items) {
                $items[] = [
                    'title' => "{$wo->wo_number} ({$wo->status})",
                    'subtitle' => ($wo->product?->name ?? '') . " • Batch {$wo->batch_number}",
                    'url' => route('production.index', ['search' => $wo->wo_number]),
                    'badge' => 'Produksi',
                    'icon' => 'factory',
                ];
            });

        Invoice::with('customer')
            ->where('invoice_number', 'like', "%{$q}%")
            ->limit(3)->get()
            ->each(function ($inv) use (&$items) {
                $items[] = [
                    'title' => "{$inv->invoice_number} • {$inv->status}",
                    'subtitle' => ($inv->customer?->name ?? '') . ' • Rp ' . number_format((float) $inv->total_amount, 0, ',', '.'),
                    'url' => route('sales.invoices.show', $inv->id),
                    'badge' => 'Invoice',
                    'icon' => 'file-text',
                ];
            });

        return response()->json(['items' => $items]);
    }

    public function markNotificationRead(ErpNotification $notification): RedirectResponse
    {
        $notification->update(['is_read' => true]);

        return redirect($notification->link ?: route('dashboard'));
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        ErpNotification::where('is_read', false)->update(['is_read' => true]);

        return back()->with('toast_success', 'Semua notifikasi ditandai telah dibaca.');
    }
}
