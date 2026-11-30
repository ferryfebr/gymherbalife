<?php

namespace App\Enums;

enum TierChangeReason: string
{
    case AutoJoin = 'auto_join';
    case AutoUpgrade = 'auto_upgrade';
    case Manual = 'manual';
    case Import = 'import';

    public function label(): string
    {
        return match ($this) {
            self::AutoJoin => 'Otomatis menjadi member',
            self::AutoUpgrade => 'Naik tier otomatis',
            self::Manual => 'Diubah manual',
            self::Import => 'Import member lama',
        };
    }
}
