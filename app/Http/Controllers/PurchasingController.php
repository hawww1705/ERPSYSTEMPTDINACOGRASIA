<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseOrderRequest;
use App\Models\BankAccount;
use App\Models\GoodsReceipt;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Models\Warehouse;
use App\Services\PurchasingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchasingController extends Controller
{
    public function __construct(
        protected PurchasingService $purchasingService
    ) {}

    public function index(Request $request): View
    {
        $poQuery = PurchaseOrder::with(['supplier', 'warehouse', 'items.material.unit', 'goodsReceipts']);

        if ($search = trim((string) $request->query('search', ''))) {
            $poQuery->where('po_number', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }
        if ($status = $request->query('status')) {
            $poQuery->where('status', $status);
        }

        $purchaseOrders = $poQuery->latest('order_date')->latest('id')->paginate(10)->withQueryString();
        $goodsReceipts = GoodsReceipt::with(['purchaseOrder', 'supplier', 'warehouse', 'items.material'])->latest('receipt_date')->limit(8)->get();

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::whereIn('type', ['Bahan Baku', 'Kemasan'])->orderBy('name')->get();
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::orderBy('name')->get();
        }
        $materials = Material::with('unit')->orderBy('name')->get();

        $stats = [
            'open_po' => PurchaseOrder::whereIn('status', ['Draft', 'Dikirim', 'Diterima Sebagian'])->count(),
            'total_po_month' => (float) PurchaseOrder::whereDate('order_date', '>=', now()->startOfMonth())->sum('total_amount'),
            'grn_count' => GoodsReceipt::count(),
            'unpaid_ap' => (float) SupplierPayable::where('status', '!=', 'Lunas')->selectRaw('SUM(total_amount - paid_amount) as rem')->value('rem'),
        ];

        return view('purchasing.index', compact('purchaseOrders', 'goodsReceipts', 'suppliers', 'warehouses', 'materials', 'stats'));
    }

    public function storePo(PurchaseOrderRequest $request): RedirectResponse
    {
        $po = $this->purchasingService->createPurchaseOrder($request->validated());

        return redirect()->route('purchasing.index')
            ->with('toast_success', "Purchase Order {$po->po_number} berhasil dibuat & siap diterima (GRN).");
    }

    public function showReceive(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'warehouse', 'items.material.unit']);
        $warehouses = Warehouse::orderBy('name')->get();

        return view('purchasing.receive', compact('purchaseOrder', 'warehouses'));
    }

    public function storeGrn(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate([
            'receipt_date' => 'required|date',
            'warehouse_id' => 'required|exists:warehouses,id',
            'delivery_note_ref' => 'nullable|string|max:80',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.received_qty' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:60',
            'items.*.expired_at' => 'nullable|date',
        ]);

        $grn = $this->purchasingService->receiveGoods($purchaseOrder, $validated);

        return redirect()->route('purchasing.index')
            ->with('toast_success', "GRN {$grn->grn_number} berhasil dicatat! Stok bahan baku bertambah & Hutang Supplier tercatat otomatis.");
    }

    public function payables(Request $request): View
    {
        $query = SupplierPayable::with(['supplier', 'purchaseOrder', 'goodsReceipt']);
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        $payables = $query->orderByRaw("CASE status WHEN 'Jatuh Tempo' THEN 1 WHEN 'Belum Lunas' THEN 2 WHEN 'Dibayar Sebagian' THEN 3 ELSE 4 END")
            ->orderBy('due_date', 'asc')
            ->paginate(12)
            ->withQueryString();

        $bankAccounts = BankAccount::where('is_active', true)->orderBy('name')->get();
        $summary = [
            'total_outstanding' => (float) SupplierPayable::where('status', '!=', 'Lunas')->selectRaw('SUM(total_amount - paid_amount) as v')->value('v'),
            'overdue_total' => (float) SupplierPayable::where('status', 'Jatuh Tempo')->selectRaw('SUM(total_amount - paid_amount) as v')->value('v'),
            'paid_total' => (float) SupplierPayable::sum('paid_amount'),
        ];

        return view('purchasing.payables', compact('payables', 'bankAccounts', 'summary'));
    }

    public function payPayable(Request $request, SupplierPayable $payable): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'payment_date' => 'required|date',
        ]);

        $this->purchasingService->payPayable($payable, $validated);

        return redirect()->route('purchasing.payables')
            ->with('toast_success', "Pembayaran hutang {$payable->payable_number} berhasil dicatat di Kas & Bank.");
    }
}
