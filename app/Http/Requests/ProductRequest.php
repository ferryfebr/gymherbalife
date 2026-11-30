<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'cost' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'stock' => $this->isMethod('post')
                ? ['required', 'integer', 'min:0', 'max:1000000000']
                : ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
