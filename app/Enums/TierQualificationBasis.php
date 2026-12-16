<?php

namespace App\Enums;

enum TierQualificationBasis: string
{
    case Spend = 'spend';
    case Points = 'points';

    public function label(): string
    {
        return match ($this) {
            self::Spend => 'Minimal belanja',
            self::Points => 'Minimal poin',
        };
    }
}
