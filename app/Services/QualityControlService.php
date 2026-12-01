<?php

namespace App\Services;

use App\Models\QcInspection;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QualityControlService
{
    public function __construct(
        protected DocumentNumberService $docNumber
    ) {}

    public function createInspection(array $data): QcInspection
    {
        $wo = WorkOrder::findOrFail($data['work_order_id']);
        $qcNumber = $this->docNumber->next('QC');

        $qc = QcInspection::create([
            'qc_number' => $qcNumber,
            'work_order_id' => $wo->id,
            'product_id' => $wo->product_id,
            'batch_number' => $wo->batch_number,
            'inspection_date' => $data['inspection_date'] ?? now()->toDateString(),
            'sample_size' => (int) ($data['sample_size'] ?? 10),
            'aroma_pass' => (bool) ($data['aroma_pass'] ?? true),
            'aroma_note' => $data['aroma_note'] ?? null,
            'texture_pass' => (bool) ($data['texture_pass'] ?? true),
            'texture_note' => $data['texture_note'] ?? null,
            'weight_pass' => (bool) ($data['weight_pass'] ?? true),
            'weight_measured' => $data['weight_measured'] ?? null,
            'packaging_pass' => (bool) ($data['packaging_pass'] ?? true),
            'packaging_note' => $data['packaging_note'] ?? null,
            'status' => $data['status'] ?? 'Menunggu',
            'inspector_name' => $data['inspector_name'] ?? (Auth::user()?->name ?? 'Tim QC'),
            'summary_notes' => $data['summary_notes'] ?? null,
        ]);

        ActivityLogger::log('Quality Control', 'Buat Inspeksi QC', "Inspeksi {$qcNumber} dibuat untuk Batch {$wo->batch_number} ({$qc->status}).", $qcNumber);

        return $qc;
    }

    public function updateInspection(QcInspection $qc, array $data): QcInspection
    {
        return DB::transaction(function () use ($qc, $data) {
            $qc->update([
                'sample_size' => (int) ($data['sample_size'] ?? $qc->sample_size),
                'aroma_pass' => (bool) ($data['aroma_pass'] ?? false),
                'aroma_note' => $data['aroma_note'] ?? $qc->aroma_note,
                'texture_pass' => (bool) ($data['texture_pass'] ?? false),
                'texture_note' => $data['texture_note'] ?? $qc->texture_note,
                'weight_pass' => (bool) ($data['weight_pass'] ?? false),
                'weight_measured' => $data['weight_measured'] ?? $qc->weight_measured,
                'packaging_pass' => (bool) ($data['packaging_pass'] ?? false),
                'packaging_note' => $data['packaging_note'] ?? $qc->packaging_note,
                'status' => $data['status'],
                'inspector_name' => $data['inspector_name'] ?? (Auth::user()?->name ?? $qc->inspector_name),
                'summary_notes' => $data['summary_notes'] ?? $qc->summary_notes,
            ]);

            ActivityLogger::log('Quality Control', 'Update Hasil QC', "Hasil QC {$qc->qc_number} (Batch {$qc->batch_number}) ditetapkan: {$qc->status}.", $qc->qc_number);

            return $qc;
        });
    }
}
