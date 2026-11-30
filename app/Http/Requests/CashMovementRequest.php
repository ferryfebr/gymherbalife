<?php

namespace App\Http\Requests;

use App\Enums\CashMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashMovementRequest extends FormRequest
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
            'type' => ['required', Rule::in([CashMovementType::In->value, CashMovementType::Out->value])],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
