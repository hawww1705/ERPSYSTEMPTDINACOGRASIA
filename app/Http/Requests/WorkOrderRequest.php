<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => 'required|exists:products,id',
            'bom_id' => 'nullable|exists:boms,id',
            'production_plan_id' => 'nullable|exists:production_plans,id',
            'warehouse_material_id' => 'required|exists:warehouses,id',
            'warehouse_finished_id' => 'required|exists:warehouses,id',
            'planned_qty' => 'required|numeric|min:1',
            'planned_start_date' => 'required|date',
            'planned_end_date' => 'nullable|date',
            'is_oem' => 'nullable|boolean',
            'oem_customer_id' => 'nullable|exists:customers,id',
            'oem_spec' => 'nullable|string',
            'notes' => 'nullable|string',
        ];
    }
}
