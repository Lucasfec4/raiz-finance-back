<?php

namespace App\Http\Requests\Receipt;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'transaction_id' => ['nullable', 'integer', 'exists:transactions,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'issued_at' => ['nullable', 'date'],
        ];
    }
}
