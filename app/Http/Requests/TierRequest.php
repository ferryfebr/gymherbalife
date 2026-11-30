<?php

namespace App\Http\Requests;

use App\Models\MemberTier;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TierRequest extends FormRequest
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
        $tier = $this->route('tier');

        return [
            'name' => ['required', 'string', 'max:100'],
            'level' => [
                'required',
                'integer',
                'min:1',
                'max:999',
                Rule::unique('member_tiers', 'level')->ignore($tier),
            ],
            'min_spend' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $level = (int) $this->input('level');
                $minSpend = (int) $this->input('min_spend');
                $current = $this->route('tier');

                $previous = MemberTier::query()
                    ->where('level', '<', $level)
                    ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                    ->orderByDesc('level')
                    ->first();

                $next = MemberTier::query()
                    ->where('level', '>', $level)
                    ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                    ->orderBy('level')
                    ->first();

                if ($previous !== null && $minSpend <= $previous->min_spend) {
                    $validator->errors()->add(
                        'min_spend',
                        "Minimal belanja harus lebih besar dari {$previous->name} (Rp ".number_format($previous->min_spend, 0, ',', '.').').'
                    );
                }

                if ($next !== null && $minSpend >= $next->min_spend) {
                    $validator->errors()->add(
                        'min_spend',
                        "Minimal belanja harus lebih kecil dari {$next->name} (Rp ".number_format($next->min_spend, 0, ',', '.').').'
                    );
                }
            },
        ];
    }
}
