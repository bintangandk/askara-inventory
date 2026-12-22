<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'product_code' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_code.required' => 'Product code is required.',
            'product_code.max' => 'Product code may not be greater than 50 characters.',
            'type.required' => 'Transaction type is required.',
            'type.Illuminate\Validation\Rules\Enum' => 'Invalid transaction type (must be IN or OUT).',
            'quantity.required' => 'Quantity is required.',
            'quantity.integer' => 'Quantity must be an integer.',
            'quantity.min' => 'Quantity must be at least 1.',
        ];
    }
}
