<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'rows.*.cost' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'rows.*.price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'rows.*.points' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
            'rows.*.tier_prices' => ['nullable', 'array'],
            'rows.*.tier_prices.*' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
        ];
    }
}
