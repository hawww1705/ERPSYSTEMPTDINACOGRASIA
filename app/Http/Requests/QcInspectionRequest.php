<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QcInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sample_size' => 'required|integer|min:1|max:500',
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
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'aroma_pass' => $this->boolean('aroma_pass'),
            'texture_pass' => $this->boolean('texture_pass'),
            'weight_pass' => $this->boolean('weight_pass'),
            'packaging_pass' => $this->boolean('packaging_pass'),
        ]);
    }
}
