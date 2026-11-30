<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOwner() || $user->isCashier());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_token' => ['required', 'string', 'min:8', 'max:64'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['nullable', 'required_unless:payment_status,unpaid', Rule::enum(PaymentMethod::class)],
            'amount_paid' => [
                'nullable',
                'integer',
                'min:0',
                'max:1000000000000',
                'required_if:payment_method,cash',
            ],
            'notes' => ['nullable', 'string', 'max:500'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.type' => ['required', 'in:product,menu'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.addon_ids' => ['nullable', 'array', 'max:20'],
            'items.*.addon_ids.*' => ['integer', 'min:1', 'distinct'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ((array) $this->input('items', []) as $index => $item) {
                    if (($item['type'] ?? null) === 'menu' && empty($item['variant_id'])) {
                        $validator->errors()->add(
                            "items.{$index}.variant_id",
                            'Varian menu wajib dipilih.'
                        );
                    }
                }
            },
        ];
    }
}
