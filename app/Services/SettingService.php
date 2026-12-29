<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    /**
     * Settings keys owned by the application.
     *
     * Business defaults (gym threshold, close time, tiers) live in the seeder
     * or database, never as hardcoded business logic here.
     *
     * @var list<string>
     */
    public const KEYS = [
        'store_name',
        'store_address',
        'store_phone',
        'receipt_footer',
        'receipt_width',
        'gym_bonus_min_total',
        'gym_close_time',
        'gym_bonus_requires_product',
        'gym_monthly_product_keywords',
        'spend_includes_menu',
        'low_stock_threshold',
        'ktp_required',
    ];

    /**
     * Safe fallbacks when a setting has not been seeded yet.
     *
     * @var array<string, string>
     */
    /**
     * Settings yang boleh diubah dari halaman Pengaturan Diskon.
     * Identitas usaha dan struk sengaja tidak diedit dari form.
     *
     * @var list<string>
     */
    public const EDITABLE_KEYS = [
        'gym_bonus_min_total',
        'gym_close_time',
        'gym_bonus_requires_product',
        'gym_monthly_product_keywords',
        'spend_includes_menu',
        'low_stock_threshold',
        'ktp_required',
    ];

    /**
     * @var array<string, string>
     */
    public const FALLBACKS = [
        'store_name' => '',
        'store_address' => '',
        'store_phone' => '',
        'receipt_footer' => '',
        'receipt_width' => '48',
        'gym_bonus_min_total' => '',
        'gym_close_time' => '',
        'gym_bonus_requires_product' => '0',
        'gym_monthly_product_keywords' => 'SHAKE, ALOE, TEA, PPP',
        'spend_includes_menu' => '0',
        'low_stock_threshold' => '5',
        'ktp_required' => '0',
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        $fallback = $default ?? self::FALLBACKS[$key] ?? null;

        return Cache::rememberForever($this->cacheKey($key), function () use ($key, $fallback) {
            $value = Setting::query()->whereKey($key)->value('value');

            return $value ?? $fallback;
        });
    }

    public function set(string $key, mixed $value, ?int $userId = null): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value === null ? null : (string) $value,
                'updated_by' => $userId,
                'updated_at' => now(),
            ]
        );

        Cache::forget($this->cacheKey($key));
    }

    public function boolean(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOL);
    }

    public function integer(string $key): int
    {
        return (int) $this->get($key);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return collect(self::KEYS)
            ->mapWithKeys(fn (string $key) => [$key => $this->get($key)])
            ->all();
    }

    private function cacheKey(string $key): string
    {
        // Prefix versi agar cache setting lama otomatis diabaikan setelah update aplikasi.
        return "settings.v2.{$key}";
    }
}
