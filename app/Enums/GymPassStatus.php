<?php

namespace App\Enums;

enum GymPassStatus: string
{
    case Active = 'active';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Pass aktif',
            self::Void => 'Pass batal',
        };
    }
}
