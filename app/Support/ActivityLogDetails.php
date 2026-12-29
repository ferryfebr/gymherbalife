<?php

namespace App\Support;

use BackedEnum;

final class ActivityLogDetails
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'name' => 'Nama',
        'description' => 'Keterangan',
        'price' => 'Harga Jual',
        'cost' => 'HPP / Modal',
        'points' => 'VP',
        'stock' => 'Stok',
        'is_active' => 'Status Aktif',
        'notes' => 'Catatan',
        'phone' => 'Nomor HP',
        'username' => 'Username',
        'email' => 'Email',
        'password' => 'Password',
        'member_tier_id' => 'Diskon Member',
        'diskon' => 'Diskon Member',
        'foto_ktp' => 'Foto KTP',
        'discount_percent' => 'Besar Diskon (%)',
        'level' => 'Urutan',
        'min_spend' => 'Minimal Belanja',
        'min_points' => 'Minimal Poin',
        'qualification_basis' => 'Syarat Naik Diskon',
        'gym_bonus_min_total' => 'Minimal Belanja Free Gym 1 Hari',
        'gym_close_time' => 'Jam Tutup Gym',
        'gym_bonus_requires_product' => 'Wajib Produk untuk Free Gym',
        'gym_monthly_product_keywords' => 'Produk Free Gym 1 Bulan',
        'spend_includes_menu' => 'Hitung Menu ke Total Belanja',
        'low_stock_threshold' => 'Batas Stok Menipis',
        'ktp_required' => 'Wajib Foto KTP',
        'invoice_no' => 'Invoice',
        'grand_total' => 'Total',
        'subtotal' => 'Subtotal',
        'discount_total' => 'Diskon',
        'spend_amount' => 'Total Belanja Member',
        'opening_cash' => 'Kas Awal',
        'closing_cash' => 'Kas Akhir',
        'expected_cash' => 'Kas Seharusnya',
        'difference' => 'Selisih',
        'amount' => 'Nominal',
        'amount_paid' => 'Dibayar',
        'change_amount' => 'Kembalian',
        'payment_method' => 'Metode Bayar',
        'qty' => 'Jumlah',
        'stock_after' => 'Stok Setelahnya',
        'note' => 'Catatan',
        'reason' => 'Alasan',
        'type' => 'Jenis',
        'before' => 'Sebelum',
        'after' => 'Sesudah',
        'unit_price' => 'Harga Satuan',
        'discount_amount' => 'Diskon',
        'cost_price' => 'HPP / Modal',
        'line_total' => 'Subtotal Item',
    ];

    /**
     * @var list<string>
     */
    private const MONEY_FIELDS = [
        'price', 'cost', 'cost_price', 'unit_price', 'discount_amount', 'line_total',
        'min_spend', 'gym_bonus_min_total', 'grand_total', 'subtotal', 'discount_total',
        'spend_amount', 'opening_cash', 'closing_cash', 'expected_cash', 'difference',
        'amount', 'amount_paid', 'change_amount',
    ];

    /**
     * @var list<string>
     */
    private const BOOLEAN_FIELDS = [
        'is_active', 'gym_bonus_requires_product', 'spend_includes_menu', 'ktp_required',
    ];

    /**
     * @param  array<string, mixed>|null  $meta
     * @return list<string>
     */
    public static function lines(?array $meta): array
    {
        if (! is_array($meta) || $meta === []) {
            return [];
        }

        $lines = [];

        if (isset($meta['details']) && is_array($meta['details'])) {
            foreach ($meta['details'] as $detail) {
                if (is_scalar($detail) && trim((string) $detail) !== '') {
                    $lines[] = (string) $detail;
                }
            }
        }

        if (isset($meta['changes']) && is_array($meta['changes'])) {
            foreach ($meta['changes'] as $field => $change) {
                if (! is_array($change) || ! array_key_exists('old', $change) && ! array_key_exists('new', $change)) {
                    continue;
                }

                $old = $change['old'] ?? null;
                $new = $change['new'] ?? null;

                if (self::same($old, $new)) {
                    continue;
                }

                $lines[] = self::line((string) $field, $old, $new);
            }
        }

        if (isset($meta['before'], $meta['after']) && is_array($meta['before']) && is_array($meta['after'])) {
            $fields = array_unique(array_merge(array_keys($meta['before']), array_keys($meta['after'])));

            foreach ($fields as $field) {
                $old = $meta['before'][$field] ?? null;
                $new = $meta['after'][$field] ?? null;

                if (self::same($old, $new)) {
                    continue;
                }

                $lines[] = self::line((string) $field, $old, $new);
            }
        }

        if (isset($meta['items']) && is_array($meta['items'])) {
            foreach ($meta['items'] as $item) {
                if (! is_array($item) || ! isset($item['name'])) {
                    continue;
                }

                $parts = [];

                foreach (['unit_price', 'discount_amount', 'cost_price', 'line_total'] as $field) {
                    $old = $item['old'][$field] ?? null;
                    $new = $item['new'][$field] ?? null;

                    if (self::same($old, $new)) {
                        continue;
                    }

                    $parts[] = self::label($field).' '.self::format($field, $old).' â†’ '.self::format($field, $new);
                }

                if ($parts !== []) {
                    $lines[] = $item['name'].': '.implode('; ', $parts);
                }
            }
        }

        foreach ($meta as $field => $value) {
            if (in_array($field, ['details', 'changes', 'before', 'after', 'items', 'filters'], true)) {
                if ($field === 'filters' && is_array($value)) {
                    $filterLines = [];

                    foreach ($value as $key => $filterValue) {
                        if (is_scalar($filterValue) && trim((string) $filterValue) !== '') {
                            $filterLines[] = self::label((string) $key).' '.self::format((string) $key, $filterValue);
                        }
                    }

                    if ($filterLines !== []) {
                        $lines[] = 'Filter: '.implode(', ', $filterLines);
                    }
                }

                continue;
            }

            if (! is_scalar($value) && ! $value instanceof BackedEnum && $value !== null) {
                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            $lines[] = self::label((string) $field).': '.self::format((string) $field, $value);
        }

        return array_values(array_unique($lines));
    }

    public static function asText(?array $meta): string
    {
        return implode(' | ', self::lines($meta));
    }

    private static function line(string $field, mixed $old, mixed $new): string
    {
        return self::label($field).': '.self::format($field, $old).' â†’ '.self::format($field, $new);
    }

    private static function label(string $field): string
    {
        if (str_starts_with($field, 'tier_price:')) {
            return 'Harga Diskon '.substr($field, strlen('tier_price:'));
        }

        if (str_starts_with($field, 'tier_price.')) {
            return 'Harga Diskon';
        }

        return self::LABELS[$field] ?? ucfirst(str_replace(['_', '.'], ' ', $field));
    }

    private static function format(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if (in_array($field, self::BOOLEAN_FIELDS, true)) {
            return filter_var($value, FILTER_VALIDATE_BOOL) ? 'Ya' : 'Tidak';
        }

        if ($field === 'qualification_basis') {
            return match ((string) $value) {
                'spend' => 'Total belanja',
                'points' => 'Kumpulkan poin',
                default => (string) $value,
            };
        }

        if (in_array($field, self::MONEY_FIELDS, true) && is_numeric($value)) {
            $amount = (int) $value;
            $sign = $amount < 0 ? '-' : '';

            return $sign.'Rp '.number_format(abs($amount), 0, ',', '.');
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        return (string) $value;
    }

    private static function same(mixed $a, mixed $b): bool
    {
        if ($a instanceof BackedEnum) {
            $a = $a->value;
        }

        if ($b instanceof BackedEnum) {
            $b = $b->value;
        }

        return (string) ($a ?? '') === (string) ($b ?? '');
    }
}
