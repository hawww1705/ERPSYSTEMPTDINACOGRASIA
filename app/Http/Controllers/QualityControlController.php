<?php

namespace App\Http\Controllers;

use App\Http\Requests\QcInspectionRequest;
use App\Models\QcInspection;
use App\Models\WorkOrder;
use App\Services\QualityControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QualityControlController extends Controller
{
    public function __construct(
        protected QualityControlService $qcService
    ) {}

    public function index(Request $request): View
    {
        $query = QcInspection::with(['workOrder.oemCustomer', 'product']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('qc_number', 'like', "%{$search}%")
                ->orWhere('batch_number', 'like', "%{$search}%")
                ->orWhereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $inspections = $query
            ->orderByRaw("CASE status WHEN 'Menunggu' THEN 1 WHEN 'Tahan' THEN 2 WHEN 'Lolos' THEN 3 ELSE 4 END")
            ->latest('inspection_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $workOrders = WorkOrder::with('product')->whereIn('status', ['Berjalan', 'QC', 'Selesai'])->latest()->get();

        $stats = [
            'waiting' => QcInspection::where('status', 'Menunggu')->count(),
            'passed' => QcInspection::where('status', 'Lolos')->count(),
            'hold' => QcInspection::where('status', 'Tahan')->count(),
            'rejected' => QcInspection::where('status', 'Ditolak')->count(),
        ];

        return view('qc.index', compact('inspections', 'workOrders', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'work_order_id' => 'required|exists:work_orders,id',
            'inspection_date' => 'required|date',
            'sample_size' => 'required|integer|min:1',
            'aroma_pass' => 'nullable|boolean',
            'aroma_note' => 'nullable|string|max:200',
            'texture_pass' => 'nullable|boolean',
            'texture_note' => 'nullable|string|max:200',
            'weight_pass' => 'nullable|boolean',
            'weight_measured' => 'nullable|string|max:80',
            'packaging_pass' => 'nullable|boolean',
            'packaging_note' => 'nullable|string|max:200',
            'status' => 'required|in:Menunggu,Lolos,Tahan,Ditolak',
            'inspector_name' => 'nullable|string|max:100',
            'summary_notes' => 'nullable|string',
        ]);

        $validated['aroma_pass'] = $request->boolean('aroma_pass');
        $validated['texture_pass'] = $request->boolean('texture_pass');
        $validated['weight_pass'] = $request->boolean('weight_pass');
        $validated['packaging_pass'] = $request->boolean('packaging_pass');

        $qc = $this->qcService->createInspection($validated);

        return back()->with('toast_success', "Inspeksi QC {$qc->qc_number} berhasil dicatat ({$qc->status}).");
    }

    public function update(QcInspectionRequest $request, QcInspection $inspection): RedirectResponse
    {
        $qc = $this->qcService->updateInspection($inspection, $request->validated());

        return back()->with('toast_success', "Checklist QC {$qc->qc_number} (Batch {$qc->batch_number}) diperbarui: {$qc->status}.");
    }
}
