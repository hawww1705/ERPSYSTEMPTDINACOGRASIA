<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkOrderRequest;
use App\Models\Bom;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductionPlan;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Services\DocumentNumberService;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(
        protected ProductionService $productionService,
        protected DocumentNumberService $docNumber
    ) {}

    public function index(Request $request): View
    {
        $query = WorkOrder::with(['product.unit', 'bom', 'oemCustomer', 'materials.material.unit', 'qcInspection']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('wo_number', 'like', "%{$search}%")
                    ->orWhere('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($request->query('oem') === '1') {
            $query->where('is_oem', true);
        }

        $workOrders = $query
            ->orderByRaw("CASE status WHEN 'Berjalan' THEN 1 WHEN 'QC' THEN 2 WHEN 'Draft' THEN 3 ELSE 4 END")
            ->latest('planned_start_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $plans = ProductionPlan::with(['product', 'oemCustomer'])->latest()->limit(8)->get();
        $products = Product::with('activeBom')->orderBy('brand')->orderBy('name')->get();
        $boms = Bom::with('product')->where('status', 'Aktif')->get();
        $warehouses = Warehouse::orderBy('name')->get();
        $oemCustomers = Customer::where('is_oem_partner', true)->orWhere('channel', 'OEM')->orderBy('name')->get();

        $stats = [
            'draft' => WorkOrder::where('status', 'Draft')->count(),
            'running' => WorkOrder::where('status', 'Berjalan')->count(),
            'qc' => WorkOrder::where('status', 'QC')->count(),
            'done' => WorkOrder::where('status', 'Selesai')->count(),
            'oem_active' => WorkOrder::where('is_oem', true)->where('status', '!=', 'Selesai')->count(),
        ];

        return view('production.index', compact(
            'workOrders',
            'plans',
            'products',
            'boms',
            'warehouses',
            'oemCustomers',
            'stats'
        ));
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period_month' => 'required|string|max:20',
            'product_id' => 'required|exists:products,id',
            'target_qty' => 'required|numeric|min:1',
            'priority' => 'required|in:Normal,Tinggi,Mendesak',
            'is_oem' => 'nullable|boolean',
            'oem_customer_id' => 'nullable|exists:customers,id',
            'notes' => 'nullable|string',
        ]);

        $plan = ProductionPlan::create([
            'plan_number' => $this->docNumber->next('PLN'),
            'period_month' => $data['period_month'],
            'product_id' => $data['product_id'],
            'target_qty' => $data['target_qty'],
            'priority' => $data['priority'],
            'is_oem' => $request->boolean('is_oem'),
            'oem_customer_id' => $data['oem_customer_id'] ?? null,
            'status' => 'Direncanakan',
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('toast_success', "Rencana produksi {$plan->plan_number} berhasil ditambahkan.");
    }

    public function storeWorkOrder(WorkOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_oem'] = $request->boolean('is_oem');
        $wo = $this->productionService->createWorkOrder($data);

        return redirect()->route('production.show', $wo)
            ->with('toast_success', "Work Order {$wo->wo_number} (Batch {$wo->batch_number}) berhasil dibuat berbasis BOM.");
    }

    public function show(WorkOrder $workOrder): View
    {
        $workOrder->load(['product.unit', 'bom.items.material.unit', 'materials.material.unit', 'materialWarehouse', 'finishedWarehouse', 'oemCustomer', 'qcInspection']);

        return view('production.show', compact('workOrder'));
    }

    public function transition(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'target_status' => 'required|in:Draft,Berjalan,QC,Selesai',
            'good_qty' => 'nullable|numeric|min:0',
            'reject_qty' => 'nullable|numeric|min:0',
        ]);

        $wo = $this->productionService->transitionStatus($workOrder, $validated['target_status'], $validated);

        $msg = match ($wo->status) {
            'Berjalan' => "Work Order {$wo->wo_number} mulai dijalankan di lini produksi.",
            'QC' => "Work Order {$wo->wo_number} masuk tahap Quality Control. Form inspeksi batch otomatis tersedia.",
            'Selesai' => "Work Order {$wo->wo_number} SELESAI! Bahan baku berkurang sesuai BOM & {$wo->good_qty} unit masuk stok barang jadi ({$wo->batch_number}).",
            default => "Status Work Order {$wo->wo_number} diperbarui menjadi {$wo->status}.",
        };

        return back()->with('toast_success', $msg);
    }
}
