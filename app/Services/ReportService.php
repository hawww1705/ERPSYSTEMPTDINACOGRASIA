<?php

namespace App\Services;

use App\Models\Bom;
use App\Models\Invoice;
use App\Models\StockBatch;
use App\Models\SupplierPayable;
use App\Models\WorkOrder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportService
{
    public function getReportData(string $type, string $startDate, string $endDate): array
    {
        return match ($type) {
            'penjualan' => $this->salesReport($startDate, $endDate),
            'stok' => $this->stockReport(),
            'produksi' => $this->productionReport($startDate, $endDate),
            'hpp' => $this->hppReport(),
            'ar_ap' => $this->arApReport($startDate, $endDate),
            default => $this->salesReport($startDate, $endDate),
        };
    }

    protected function salesReport(string $startDate, string $endDate): array
    {
        $invoices = Invoice::with(['customer', 'salesOrder'])
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->orderByDesc('invoice_date')
            ->get();

        return [
            'title' => 'Laporan Penjualan & PPN',
            'columns' => ['No. Invoice', 'Tanggal', 'Pelanggan', 'Channel', 'Subtotal', 'PPN 11%', 'Total', 'Status'],
            'rows' => $invoices->map(fn ($inv) => [
                $inv->invoice_number,
                $inv->invoice_date->format('d/m/Y'),
                $inv->customer?->name ?? '-',
                $inv->salesOrder?->channel ?? ($inv->customer?->channel ?? '-'),
                (float) $inv->subtotal,
                (float) $inv->tax_amount,
                (float) $inv->total_amount,
                $inv->status,
            ])->all(),
            'summary' => [
                'Total Transaksi' => $invoices->count() . ' Invoice',
                'Total DPP' => 'Rp ' . number_format((float) $invoices->sum('subtotal'), 0, ',', '.'),
                'Total PPN 11%' => 'Rp ' . number_format((float) $invoices->sum('tax_amount'), 0, ',', '.'),
                'Total Omzet' => 'Rp ' . number_format((float) $invoices->sum('total_amount'), 0, ',', '.'),
            ],
            'currency_cols' => [4, 5, 6],
        ];
    }

    protected function stockReport(): array
    {
        $batches = StockBatch::with(['product', 'material', 'warehouse'])
            ->where('current_qty', '>', 0)
            ->orderBy('expired_at', 'asc')
            ->get();

        return [
            'title' => 'Laporan Persediaan & Batch FEFO',
            'columns' => ['Tipe', 'Kode', 'Nama Item', 'Gudang', 'No. Batch', 'Kedaluwarsa', 'Stok', 'Nilai Stok'],
            'rows' => $batches->map(fn ($b) => [
                $b->item_type === 'product' ? 'Barang Jadi' : ($b->material?->type ?? 'Bahan Baku'),
                $b->item_code,
                $b->item_name,
                $b->warehouse?->name ?? '-',
                $b->batch_number,
                $b->expired_at?->format('d/m/Y') ?? '-',
                (float) $b->current_qty,
                round((float) $b->current_qty * (float) $b->unit_cost, 2),
            ])->all(),
            'summary' => [
                'Total Batch Aktif' => $batches->count() . ' Batch',
                'Total Qty' => number_format((float) $batches->sum('current_qty'), 0, ',', '.'),
                'Nilai Persediaan' => 'Rp ' . number_format((float) $batches->sum(fn ($b) => (float) $b->current_qty * (float) $b->unit_cost), 0, ',', '.'),
            ],
            'currency_cols' => [7],
        ];
    }

    protected function productionReport(string $startDate, string $endDate): array
    {
        $orders = WorkOrder::with(['product', 'oemCustomer'])
            ->whereBetween('planned_start_date', [$startDate, $endDate])
            ->orderByDesc('planned_start_date')
            ->get();

        $totalGood = (float) $orders->sum('good_qty');
        $totalReject = (float) $orders->sum('reject_qty');
        $yieldRate = ($totalGood + $totalReject) > 0 ? round(($totalGood / ($totalGood + $totalReject)) * 100, 1) : 100;

        return [
            'title' => 'Laporan Produksi & Efisiensi Yield',
            'columns' => ['No. WO', 'Batch', 'Produk', 'Tipe', 'Target', 'Hasil Baik', 'Reject', 'Status'],
            'rows' => $orders->map(fn ($wo) => [
                $wo->wo_number,
                $wo->batch_number,
                $wo->product?->name ?? '-',
                $wo->is_oem ? ('OEM: ' . ($wo->oemCustomer?->name ?? 'Mitra')) : ($wo->product?->brand ?? 'Internal'),
                (float) $wo->planned_qty,
                (float) $wo->good_qty,
                (float) $wo->reject_qty,
                $wo->status,
            ])->all(),
            'summary' => [
                'Total Work Order' => $orders->count() . ' WO',
                'Total Output Baik' => number_format($totalGood, 0, ',', '.') . ' Unit',
                'Total Reject' => number_format($totalReject, 0, ',', '.') . ' Unit',
                'Rata-rata Yield' => $yieldRate . '%',
            ],
            'currency_cols' => [],
        ];
    }

    protected function hppReport(): array
    {
        $boms = Bom::with('product')->where('status', 'Aktif')->get();

        return [
            'title' => 'Laporan Analisis HPP & Margin Produk',
            'columns' => ['SKU', 'Produk', 'Merek', 'Versi BOM', 'Biaya Bahan/Batch', 'HPP/Unit', 'Harga Jual', 'Margin (%)'],
            'rows' => $boms->map(function ($b) {
                $sell = (float) ($b->product?->selling_price ?? 0);
                $hpp = (float) $b->hpp_per_unit;
                $margin = $sell > 0 ? round((($sell - $hpp) / $sell) * 100, 1) . '%' : '0%';
                return [
                    $b->product?->sku ?? '-',
                    $b->product?->name ?? '-',
                    $b->product?->brand ?? '-',
                    $b->version,
                    (float) $b->material_cost_total,
                    $hpp,
                    $sell,
                    $margin,
                ];
            })->all(),
            'summary' => [
                'Formula Aktif' => $boms->count() . ' Produk',
                'Rata-rata HPP' => 'Rp ' . number_format((float) $boms->avg('hpp_per_unit'), 0, ',', '.'),
            ],
            'currency_cols' => [4, 5, 6],
        ];
    }

    protected function arApReport(string $startDate, string $endDate): array
    {
        $invoices = Invoice::with('customer')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->get();

        $payables = SupplierPayable::with('supplier')
            ->whereBetween('issue_date', [$startDate, $endDate])
            ->get();

        $rows = [];
        foreach ($invoices as $inv) {
            $rows[] = [
                'Piutang (AR)',
                $inv->invoice_number,
                $inv->customer?->name ?? '-',
                $inv->due_date->format('d/m/Y'),
                (float) $inv->total_amount,
                (float) $inv->paid_amount,
                $inv->remaining_amount,
                $inv->status,
            ];
        }
        foreach ($payables as $ap) {
            $rows[] = [
                'Hutang (AP)',
                $ap->payable_number,
                $ap->supplier?->name ?? '-',
                $ap->due_date->format('d/m/Y'),
                (float) $ap->total_amount,
                (float) $ap->paid_amount,
                $ap->remaining_amount,
                $ap->status,
            ];
        }

        return [
            'title' => 'Laporan Piutang Pelanggan (AR) & Hutang Supplier (AP)',
            'columns' => ['Kategori', 'No. Dokumen', 'Mitra / Pihak', 'Jatuh Tempo', 'Total', 'Terbayar', 'Sisa', 'Status'],
            'rows' => $rows,
            'summary' => [
                'Sisa Piutang (AR)' => 'Rp ' . number_format((float) $invoices->sum(fn ($i) => $i->remaining_amount), 0, ',', '.'),
                'Sisa Hutang (AP)' => 'Rp ' . number_format((float) $payables->sum(fn ($p) => $p->remaining_amount), 0, ',', '.'),
                'Net Posisi AR-AP' => 'Rp ' . number_format((float) $invoices->sum(fn ($i) => $i->remaining_amount) - (float) $payables->sum(fn ($p) => $p->remaining_amount), 0, ',', '.'),
            ],
            'currency_cols' => [4, 5, 6],
        ];
    }

    public function buildExcel(array $report, string $startDate, string $endDate): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan ERP');

        $colCount = count($report['columns']);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', 'PT DINACO GRASIA — ' . strtoupper($report['title']));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('4A2C4A');

        $sheet->setCellValue('A2', "Periode: {$startDate} s/d {$endDate}  |  Dicetak: " . now()->format('d/m/Y H:i'));
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('8B7A8F');

        // Header Row
        $headerRow = 4;
        foreach ($report['columns'] as $i => $colName) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $colName);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '4A2C4A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FBCFE8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Data Rows
        $rowIdx = 5;
        $currencyCols = $report['currency_cols'] ?? [];
        foreach ($report['rows'] as $row) {
            foreach ($row as $i => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$colLetter}{$rowIdx}", $val);
                if (in_array($i, $currencyCols, true) && is_numeric($val)) {
                    $sheet->getStyle("{$colLetter}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                }
            }
            $rowIdx++;
        }

        foreach (range(1, $colCount) as $idx) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx))->setAutoSize(true);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'dinaco_rpt_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpFile);

        return $tmpFile;
    }
}
