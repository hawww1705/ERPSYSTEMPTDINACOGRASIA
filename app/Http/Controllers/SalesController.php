<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalesOrderRequest;
use App\Models\BankAccount;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesQuotation;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use App\Services\AutomationService;
use App\Services\SalesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function __construct(
        protected SalesService $salesService,
        protected AutomationService $automation
    ) {}

    public function quotations(Request $request): View
    {
        $quotations = SalesQuotation::with(['customer', 'items.product'])
            ->latest('quotation_date')
            ->latest('id')
            ->paginate(10);

        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('brand')->orderBy('name')->get();
        $warehouses = Warehouse::where('type', 'Barang Jadi')->get();
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::all();
        }

        return view('sales.quotations', compact('quotations', 'customers', 'products', 'warehouses'));
    }

    public function storeQuotation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'quotation_date' => 'required|date',
            'valid_until' => 'required|date',
            'channel' => 'required|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        $qt = $this->salesService->createQuotation($validated);

        return back()->with('toast_success', "Penawaran {$qt->quotation_number} berhasil dibuat.");
    }

    public function convertQuotation(Request $request, SalesQuotation $quotation): RedirectResponse
    {
        $warehouse = Warehouse::where('type', 'Barang Jadi')->first() ?? Warehouse::first();
        $so = $this->salesService->convertQuotationToOrder($quotation, $warehouse->id);

        return redirect()->route('sales.orders')
            ->with('toast_success', "Penawaran {$quotation->quotation_number} berhasil dikonversi menjadi Sales Order {$so->so_number}!");
    }

    public function orders(Request $request): View
    {
        $query = SalesOrder::with(['customer', 'warehouse', 'items.product', 'deliveryOrders', 'invoices']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('so_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }
        if ($channel = $request->query('channel')) {
            $query->where('channel', $channel);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->latest('order_date')->latest('id')->paginate(10)->withQueryString();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('brand')->orderBy('name')->get();
        $warehouses = Warehouse::where('type', 'Barang Jadi')->get();
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::all();
        }

        $stats = [
            'total_so' => SalesOrder::count(),
            'confirmed' => SalesOrder::where('status', 'Dikonfirmasi')->count(),
            'modern_trade' => (float) SalesOrder::where('channel', 'Modern Trade')->sum('total_amount'),
            'oem_sales' => (float) SalesOrder::where('channel', 'OEM')->sum('total_amount'),
        ];

        return view('sales.orders', compact('orders', 'customers', 'products', 'warehouses', 'stats'));
    }

    public function storeOrder(SalesOrderRequest $request): RedirectResponse
    {
        $so = $this->salesService->createSalesOrder($request->validated());

        return redirect()->route('sales.orders')
            ->with('toast_success', "Sales Order {$so->so_number} berhasil dibuat (sudah termasuk PPN 11%).");
    }

    public function deliveries(Request $request): View
    {
        $deliveries = DeliveryOrder::with(['salesOrder', 'customer', 'warehouse', 'items.product', 'invoice'])
            ->latest('delivery_date')
            ->latest('id')
            ->paginate(12);

        $readyOrders = SalesOrder::with('customer')
            ->where('status', 'Dikonfirmasi')
            ->latest('order_date')
            ->get();

        return view('sales.deliveries', compact('deliveries', 'readyOrders'));
    }

    public function storeDelivery(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $data = $request->validate([
            'delivery_date' => 'nullable|date',
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:30',
            'notes' => 'nullable|string',
        ]);

        $do = $this->salesService->createDeliveryOrder($salesOrder, $data);

        return redirect()->route('sales.deliveries')
            ->with('toast_success', "Surat Jalan {$do->do_number} terbit! Stok barang jadi berkurang otomatis sesuai urutan FEFO.");
    }

    public function createInvoiceFromDo(DeliveryOrder $deliveryOrder): RedirectResponse
    {
        $invoice = $this->salesService->createInvoiceFromDelivery($deliveryOrder);

        return redirect()->route('sales.invoices.show', $invoice)
            ->with('toast_success', "Invoice {$invoice->invoice_number} dibuat 1-klik dari {$deliveryOrder->do_number} (PPN 11% otomatis)!");
    }

    public function invoices(Request $request): View
    {
        $this->automation->syncOverdueInvoices();

        $query = Invoice::with(['customer', 'salesOrder', 'deliveryOrder']);
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('invoice_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $invoices = $query
            ->orderByRaw("CASE status WHEN 'Jatuh Tempo' THEN 1 WHEN 'Terkirim' THEN 2 WHEN 'Dibayar Sebagian' THEN 3 ELSE 4 END")
            ->latest('invoice_date')
            ->paginate(12)
            ->withQueryString();

        $bankAccounts = BankAccount::where('is_active', true)->orderBy('name')->get();

        $stats = [
            'total_invoiced' => (float) Invoice::where('status', '!=', 'Draft')->sum('total_amount'),
            'total_paid' => (float) Invoice::sum('paid_amount'),
            'outstanding' => (float) Invoice::where('status', '!=', 'Lunas')->selectRaw('SUM(total_amount - paid_amount) as v')->value('v'),
            'overdue' => (float) Invoice::where('status', 'Jatuh Tempo')->selectRaw('SUM(total_amount - paid_amount) as v')->value('v'),
        ];

        return view('sales.invoices', compact('invoices', 'bankAccounts', 'stats'));
    }

    public function showInvoice(Invoice $invoice): View
    {
        $this->automation->syncOverdueInvoices();
        $invoice->refresh()->load(['customer', 'salesOrder', 'deliveryOrder.items', 'items.product']);
        $company = CompanySetting::current();
        $bankAccounts = BankAccount::where('is_active', true)->orderBy('name')->get();

        return view('sales.invoice-show', compact('invoice', 'company', 'bankAccounts'));
    }

    public function pdfInvoice(Invoice $invoice): Response
    {
        $invoice->load(['customer', 'salesOrder', 'deliveryOrder', 'items.product']);
        $company = CompanySetting::current();

        $pdf = Pdf::loadView('sales.invoice-pdf', compact('invoice', 'company'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream($invoice->invoice_number . '.pdf');
    }

    public function payInvoice(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'payment_date' => 'required|date',
        ]);

        $this->salesService->recordInvoicePayment($invoice, $validated);

        return back()->with('toast_success', "Pelunasan piutang {$invoice->invoice_number} berhasil dicatat ke Kas & Bank.");
    }

    public function returns(): View
    {
        $returns = SalesReturn::with(['customer', 'invoice', 'product'])->latest('return_date')->paginate(12);
        $customers = Customer::orderBy('name')->get();
        $invoices = Invoice::latest('invoice_date')->limit(30)->get();
        $products = Product::orderBy('name')->get();

        return view('sales.returns', compact('returns', 'customers', 'invoices', 'products'));
    }

    public function storeReturn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'return_date' => 'required|date',
            'customer_id' => 'required|exists:customers,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:1',
            'refund_amount' => 'nullable|numeric|min:0',
            'reason' => 'required|string|max:200',
            'condition' => 'required|in:Layak Jual,Rusak/Reject',
            'status' => 'required|in:Menunggu,Disetujui,Selesai',
            'notes' => 'nullable|string',
        ]);

        $ret = $this->salesService->createSalesReturn($validated);

        return back()->with('toast_success', "Retur {$ret->return_number} berhasil diproses.");
    }
}
