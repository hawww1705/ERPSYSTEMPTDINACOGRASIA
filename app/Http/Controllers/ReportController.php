<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public function index(Request $request): View
    {
        $type = $request->query('type', 'penjualan');
        $startDate = $request->query('start_date', now()->subMonths(5)->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $report = $this->reportService->getReportData($type, $startDate, $endDate);

        $tabs = [
            'penjualan' => ['label' => 'Penjualan & PPN', 'icon' => 'trending-up'],
            'stok' => ['label' => 'Stok & Batch FEFO', 'icon' => 'boxes'],
            'produksi' => ['label' => 'Produksi & Yield', 'icon' => 'factory'],
            'hpp' => ['label' => 'Analisis HPP', 'icon' => 'calculator'],
            'ar_ap' => ['label' => 'Piutang & Hutang', 'icon' => 'wallet'],
        ];

        return view('reports.index', compact('type', 'startDate', 'endDate', 'report', 'tabs'));
    }

    public function exportPdf(Request $request): Response
    {
        $type = $request->query('type', 'penjualan');
        $startDate = $request->query('start_date', now()->subMonths(5)->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $report = $this->reportService->getReportData($type, $startDate, $endDate);
        $company = CompanySetting::current();

        $pdf = Pdf::loadView('reports.pdf', compact('report', 'company', 'startDate', 'endDate'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("laporan-{$type}-dinaco-grasia.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $type = $request->query('type', 'penjualan');
        $startDate = $request->query('start_date', now()->subMonths(5)->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $report = $this->reportService->getReportData($type, $startDate, $endDate);
        $filePath = $this->reportService->buildExcel($report, $startDate, $endDate);

        return response()->download($filePath, "laporan-{$type}-dinaco-grasia.xlsx")->deleteFileAfterSend(true);
    }
}
