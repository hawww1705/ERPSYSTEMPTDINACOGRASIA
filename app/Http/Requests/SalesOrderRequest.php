<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_date' => 'required|date',
            'delivery_date' => 'nullable|date',
            'customer_id' => 'required|exists:customers,id',
            'channel' => 'required|in:Modern Trade,Distributor,Online,OEM',
            'marketplace_name' => 'nullable|string|max:60',
            'warehouse_id' => 'required|exists:warehouses,id',
            'po_customer_ref' => 'nullable|string|max:80',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ];
    }
}
