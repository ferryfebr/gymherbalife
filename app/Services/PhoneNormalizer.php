<?php

namespace App\Services;

class PhoneNormalizer
{
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function isValid(string $normalized): bool
    {
        return preg_match('/^62[0-9]{8,13}$/', $normalized) === 1;
    }
}
