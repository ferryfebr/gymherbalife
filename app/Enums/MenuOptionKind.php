<?php

namespace App\Enums;

enum MenuOptionKind: string
{
    case Variant = 'variant';
    case Addon = 'addon';

    public function label(): string
    {
        return match ($this) {
            self::Variant => 'Varian',
            self::Addon => 'Add-on',
        };
    }
}
