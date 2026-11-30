<?php

namespace App\Enums;

enum CashMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Kas masuk',
            self::Out => 'Kas keluar',
            self::Refund => 'Pengembalian dana',
        };
    }

    public function isOutflow(): bool
    {
        return $this !== self::In;
    }
}
