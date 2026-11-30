<?php

namespace App\Enums;

enum ItemType: string
{
    case Product = 'product';
    case Menu = 'menu';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::Menu => 'Menu',
        };
    }
}
