<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('name')) {
            $this->merge(['name' => mb_strtoupper(trim((string) $this->input('name')))]);
        }

        if ($this->input('points') === null || $this->input('points') === '') {
            $this->merge(['points' => 0]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'cost' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'points' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
            'stock' => $this->isMethod('post')
                ? ['required', 'integer', 'min:0', 'max:1000000000']
                : ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'tier_prices' => ['nullable', 'array'],
            'tier_prices.*' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
