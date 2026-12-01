<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CashTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => 'required|date',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'type' => 'required|in:Penerimaan,Pembayaran',
            'category' => 'required|string|max:80',
            'amount' => 'required|numeric|min:100',
            'reference_number' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:255',
        ];
    }
}
