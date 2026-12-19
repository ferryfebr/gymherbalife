<?php

namespace App\Http\Requests;

use App\Services\PhoneNormalizer;
use App\Services\SettingService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge([
                'phone' => app(PhoneNormalizer::class)->normalize((string) $this->input('phone')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => [
                'required',
                'string',
                'regex:/^62[0-9]{8,13}$/',
                Rule::unique('customers', 'phone')->ignore($customer),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'ktp_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'member_tier_id' => [
                'nullable',
                'integer',
                Rule::exists('member_tiers', 'id'),
            ],
            'opening_spend' => [
                $this->isMethod('post') ? 'nullable' : 'prohibited',
                'integer',
                'min:0',
                'max:1000000000000',
            ],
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

                $openingSpend = (int) ($this->input('opening_spend') ?? 0);

                if ($openingSpend > 0 && ! $this->filled('member_tier_id')) {
                    $validator->errors()->add(
                        'member_tier_id',
                        'Pilih diskon untuk member lama yang memiliki total belanja sebelumnya.'
                    );
                }

                if (! app(SettingService::class)->boolean('ktp_required')) {
                    return;
                }

                $existing = $this->route('customer');
                $willBeMember = $this->filled('member_tier_id')
                    || ($existing !== null && $existing->is_member);
                $hasKtp = $this->hasFile('ktp_photo')
                    || ($existing !== null && $existing->ktp_photo_path !== null);

                if ($willBeMember && ! $hasKtp) {
                    $validator->errors()->add(
                        'ktp_photo',
                        'Foto KTP wajib dilampirkan saat member diberi diskon.'
                    );
                }
            },
        ];
    }
}
