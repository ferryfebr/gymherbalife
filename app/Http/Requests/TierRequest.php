<?php

namespace App\Http\Requests;

use App\Enums\TierQualificationBasis;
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

    protected function prepareForValidation(): void
    {
        if ($this->input('qualification_basis') === null) {
            $this->merge(['qualification_basis' => TierQualificationBasis::Spend->value]);
        }

        if ($this->input('min_points') === null || $this->input('min_points') === '') {
            $this->merge(['min_points' => 0]);
        }

        if ($this->input('min_spend') === null || $this->input('min_spend') === '') {
            $this->merge(['min_spend' => 0]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tier = $this->route('tier');

        return [
            'name' => ['nullable', 'string', 'max:100'],
            'level' => [
                'nullable',
                'integer',
                'min:1',
                'max:999',
                Rule::unique('member_tiers', 'level')->ignore($tier),
            ],
            'min_spend' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'min_points' => ['required', 'numeric', 'min:0', 'max:1000000000', 'decimal:0,2'],
            'qualification_basis' => [
                'required',
                Rule::in(array_map(fn (TierQualificationBasis $basis) => $basis->value, TierQualificationBasis::cases())),
            ],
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

                $current = $this->route('tier');
                $level = (int) ($this->input('level') ?: ($current?->level ?? ((int) MemberTier::query()->max('level') + 1)));
                $basis = TierQualificationBasis::tryFrom((string) $this->input('qualification_basis'))
                    ?? TierQualificationBasis::Spend;
                $field = $basis === TierQualificationBasis::Points ? 'min_points' : 'min_spend';
                $value = (float) $this->input($field);
                $label = $basis->label();

                $previous = MemberTier::query()
                    ->where('level', '<', $level)
                    ->where('qualification_basis', $basis->value)
                    ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                    ->orderByDesc('level')
                    ->first();

                $next = MemberTier::query()
                    ->where('level', '>', $level)
                    ->where('qualification_basis', $basis->value)
                    ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                    ->orderBy('level')
                    ->first();

                if ($previous !== null && $value <= (float) $previous->{$field}) {
                    $validator->errors()->add(
                        $field,
                        "{$label} harus lebih besar dari {$previous->discountLabel()} ({$this->thresholdLabel($basis, (float) $previous->{$field})})."
                    );
                }

                if ($next !== null && $value >= (float) $next->{$field}) {
                    $validator->errors()->add(
                        $field,
                        "{$label} harus lebih kecil dari {$next->discountLabel()} ({$this->thresholdLabel($basis, (float) $next->{$field})})."
                    );
                }
            },
        ];
    }

    private function thresholdLabel(TierQualificationBasis $basis, float $value): string
    {
        if ($basis === TierQualificationBasis::Points) {
            return $this->formatPoints($value).' poin';
        }

        return 'Rp '.number_format($value, 0, ',', '.');
    }

    private function formatPoints(float $value): string
    {
        $formatted = number_format($value, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $formatted;
    }
}
