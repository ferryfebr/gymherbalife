<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class MenuRequest extends FormRequest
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
            'is_active' => ['nullable', 'boolean'],

            'variants' => ['required', 'array', 'min:1', 'max:50'],
            'variants.*.id' => ['nullable', 'integer', 'distinct'],
            'variants.*.name' => ['required', 'string', 'max:150'],
            'variants.*.price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'variants.*.cost' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'variants.*.is_active' => ['nullable', 'boolean'],

            'addons' => ['nullable', 'array', 'max:50'],
            'addons.*.id' => ['nullable', 'integer', 'distinct'],
            'addons.*.name' => ['required', 'string', 'max:150'],
            'addons.*.price' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'addons.*.cost' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'addons.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_active')) {
                    return;
                }

                $hasActiveVariant = collect($this->input('variants', []))
                    ->contains(fn ($variant) => filter_var(
                        $variant['is_active'] ?? false,
                        FILTER_VALIDATE_BOOL
                    ));

                if (! $hasActiveVariant) {
                    $validator->errors()->add(
                        'variants',
                        'Menu aktif wajib memiliki minimal satu varian aktif.'
                    );
                }
            },
        ];
    }
}
