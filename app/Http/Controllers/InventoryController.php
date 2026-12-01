<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'all'); // all, product, material
        $warehouseId = $request->query('warehouse_id');
        $filter = $request->query('filter'); // near_expiry
        $search = trim((string) $request->query('search', ''));

        $query = StockBatch::with(['product.unit', 'material.unit', 'warehouse'])
            ->where('current_qty', '>', 0);

        if ($tab === 'product') {
            $query->where('item_type', 'product');
        } elseif ($tab === 'material') {
            $query->where('item_type', 'material');
        }

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        if ($filter === 'near_expiry') {
            $query->whereNotNull('expired_at')->whereDate('expired_at', '<=', now()->addDays(75)->toDateString());
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                    ->orWhereHas('material', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        // FEFO sorting by default
        $batches = $query
            ->orderByRaw('CASE WHEN expired_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expired_at', 'asc')
            ->paginate(14)
            ->withQueryString();

        $warehouses = Warehouse::orderBy('name')->get();

        $summary = [
            'total_value' => (float) StockBatch::where('status', 'Tersedia')->selectRaw('SUM(current_qty * unit_cost) as v')->value('v'),
            'product_batches' => StockBatch::where('item_type', 'product')->where('current_qty', '>', 0)->count(),
            'material_batches' => StockBatch::where('item_type', 'material')->where('current_qty', '>', 0)->count(),
            'near_expiry_count' => StockBatch::where('status', 'Tersedia')->where('current_qty', '>', 0)->whereNotNull('expired_at')->whereDate('expired_at', '<=', now()->addDays(60))->count(),
        ];

        return view('inventory.index', compact('batches', 'warehouses', 'tab', 'warehouseId', 'filter', 'search', 'summary'));
    }

    public function movements(): View
    {
        $warehouses = Warehouse::orderBy('name')->get();
        $activeBatches = StockBatch::with(['product', 'material', 'warehouse'])
            ->where('status', 'Tersedia')
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at', 'asc')
            ->get();

        $recentTransfers = StockMovement::with(['product', 'material', 'warehouse', 'stockBatch', 'user'])
            ->whereIn('movement_type', ['TRANSFER_IN', 'TRANSFER_OUT', 'OPNAME_ADJ'])
            ->latest('movement_date')
            ->limit(15)
            ->get();

        $opnames = StockOpname::with(['warehouse', 'items', 'creator'])->latest('opname_date')->limit(10)->get();

        return view('inventory.movements', compact('warehouses', 'activeBatches', 'recentTransfers', 'opnames'));
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stock_batch_id' => 'required|exists:stock_batches,id',
            'target_warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:200',
        ]);

        $batch = StockBatch::findOrFail($validated['stock_batch_id']);
        if ((int) $batch->warehouse_id === (int) $validated['target_warehouse_id']) {
            return back()->with('toast_error', 'Gudang tujuan harus berbeda dari gudang asal.');
        }

        try {
            $this->inventoryService->transferStock(
                $batch,
                (int) $validated['target_warehouse_id'],
                (float) $validated['quantity'],
                $validated['notes'] ?? null
            );

            return back()->with('toast_success', 'Mutasi stok antar gudang berhasil diproses.');
        } catch (\Throwable $e) {
            return back()->with('toast_error', $e->getMessage());
        }
    }

    public function storeOpname(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'stock_batch_id' => 'required|exists:stock_batches,id',
            'physical_qty' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:200',
        ]);

        $this->inventoryService->recordStockOpname(
            (int) $validated['warehouse_id'],
            [[
                'stock_batch_id' => $validated['stock_batch_id'],
                'physical_qty' => $validated['physical_qty'],
                'notes' => $validated['notes'] ?? 'Hasil hitung fisik berkala',
            ]],
            $validated['notes'] ?? null
        );

        return back()->with('toast_success', 'Stock opname & penyesuaian kartu stok berhasil disimpan.');
    }

    public function stockCard(Request $request): View
    {
        $itemType = $request->query('item_type', 'all');
        $productId = $request->query('product_id');
        $materialId = $request->query('material_id');
        $warehouseId = $request->query('warehouse_id');

        $query = StockMovement::with(['product', 'material', 'warehouse', 'stockBatch', 'user']);

        if ($itemType !== 'all') {
            $query->where('item_type', $itemType);
        }
        if ($productId) {
            $query->where('product_id', $productId);
        }
        if ($materialId) {
            $query->where('material_id', $materialId);
        }
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $movements = $query->latest('movement_date')->latest('id')->paginate(20)->withQueryString();
        $products = Product::orderBy('name')->get();
        $materials = Material::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get();

        return view('inventory.stock-card', compact(
            'movements',
            'products',
            'materials',
            'warehouses',
            'itemType',
            'productId',
            'materialId',
            'warehouseId'
        ));
    }
}
