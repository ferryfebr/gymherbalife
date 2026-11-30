<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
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
            'store_name' => ['required', 'string', 'max:100'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
            'receipt_width' => ['required', 'in:32,48'],
            'gym_bonus_min_total' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'gym_close_time' => ['required', 'date_format:H:i'],
            'gym_bonus_requires_product' => ['nullable', 'boolean'],
            'spend_includes_menu' => ['nullable', 'boolean'],
            'low_stock_threshold' => ['required', 'integer', 'min:1', 'max:1000'],
            'ktp_required' => ['nullable', 'boolean'],
        ];
    }
}
