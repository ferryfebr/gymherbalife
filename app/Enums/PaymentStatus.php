<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Paid = 'paid';
    case Unpaid = 'unpaid';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Lunas',
            self::Unpaid => 'Belum lunas',
        };
    }

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }
}
