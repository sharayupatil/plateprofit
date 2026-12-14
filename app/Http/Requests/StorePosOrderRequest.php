<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StorePosOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'external_order_id' => ['required', 'string', 'max:255'],
            'ordered_at' => ['required', 'date'],
            // Monetary limits protect against unrealistic amounts and integer overflow.
            // Values are restricted to two decimal places to match MySQL DECIMAL(12,2).
            'subtotal' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'discount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'tax' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'total' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'payment_method' => ['nullable', 'string', 'max:50'],

            // Limit order size to prevent excessively large payloads and calculations.
            'items' => ['required', 'array', 'min:1', 'max:100'],

            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(
                        'restaurant_id',
                        $this->user()->restaurant_id
                    ),
            ],

            // Quantity and unit price limits keep line-total calculations within
            // safe integer bounds and the database's DECIMAL(12,2) precision.
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'],
        ];
    }
}
