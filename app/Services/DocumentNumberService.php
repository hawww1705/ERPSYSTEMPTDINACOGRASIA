<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public const DEFAULTS = [
        'PR'    => ['name' => 'Permintaan Pembelian', 'prefix' => 'PR-', 'padding' => 4, 'include_period' => true],
        'PO'    => ['name' => 'Purchase Order', 'prefix' => 'PO-', 'padding' => 4, 'include_period' => true],
        'GRN'   => ['name' => 'Penerimaan Barang (GRN)', 'prefix' => 'GRN-', 'padding' => 4, 'include_period' => true],
        'AP'    => ['name' => 'Hutang Supplier', 'prefix' => 'AP-', 'padding' => 4, 'include_period' => true],
        'PLN'   => ['name' => 'Rencana Produksi', 'prefix' => 'PLN-', 'padding' => 4, 'include_period' => true],
        'WO'    => ['name' => 'Work Order Produksi', 'prefix' => 'WO-', 'padding' => 4, 'include_period' => true],
        'BATCH' => ['name' => 'Batch Produksi', 'prefix' => 'BATCH-', 'padding' => 4, 'include_period' => true],
        'QC'    => ['name' => 'Inspeksi Quality Control', 'prefix' => 'QC-', 'padding' => 4, 'include_period' => true],
        'QT'    => ['name' => 'Penawaran Penjualan', 'prefix' => 'QT-', 'padding' => 4, 'include_period' => true],
        'SO'    => ['name' => 'Sales Order', 'prefix' => 'SO-', 'padding' => 4, 'include_period' => true],
        'DO'    => ['name' => 'Surat Jalan', 'prefix' => 'DO-', 'padding' => 4, 'include_period' => true],
        'INV'   => ['name' => 'Invoice Penjualan', 'prefix' => 'INV-', 'padding' => 4, 'include_period' => true],
        'RET'   => ['name' => 'Retur Penjualan', 'prefix' => 'RET-', 'padding' => 4, 'include_period' => true],
        'MOV'   => ['name' => 'Mutasi Stok', 'prefix' => 'MOV-', 'padding' => 4, 'include_period' => true],
        'OPN'   => ['name' => 'Stock Opname', 'prefix' => 'OPN-', 'padding' => 4, 'include_period' => true],
        'TRX'   => ['name' => 'Transaksi Kas & Bank', 'prefix' => 'TRX-', 'padding' => 4, 'include_period' => true],
        'JRN'   => ['name' => 'Jurnal Umum', 'prefix' => 'JRN-', 'padding' => 4, 'include_period' => true],
    ];

    public function ensureDefaults(): void
    {
        foreach (self::DEFAULTS as $code => $meta) {
            DocumentSequence::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $meta['name'],
                    'prefix' => $meta['prefix'],
                    'padding' => $meta['padding'],
                    'current_number' => 0,
                    'include_period' => $meta['include_period'],
                ]
            );
        }
    }

    public function next(string $code, ?string $period = null): string
    {
        return DB::transaction(function () use ($code, $period) {
            $meta = self::DEFAULTS[$code] ?? [
                'name' => $code,
                'prefix' => $code . '-',
                'padding' => 4,
                'include_period' => true,
            ];

            $seq = DocumentSequence::lockForUpdate()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $meta['name'],
                    'prefix' => $meta['prefix'],
                    'padding' => $meta['padding'],
                    'current_number' => 0,
                    'include_period' => $meta['include_period'],
                ]
            );

            $seq->current_number = $seq->current_number + 1;
            $seq->save();

            $num = str_pad((string) $seq->current_number, $seq->padding, '0', STR_PAD_LEFT);
            if ($seq->include_period) {
                $ym = $period ?? now()->format('Ym');
                return $seq->prefix . $ym . '-' . $num;
            }

            return $seq->prefix . $num;
        });
    }
}
