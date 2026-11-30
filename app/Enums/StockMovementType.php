<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case VoidReturn = 'void_return';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stok masuk',
            self::Sale => 'Terjual',
            self::Adjustment => 'Penyesuaian',
            self::VoidReturn => 'Retur void',
        };
    }
}
