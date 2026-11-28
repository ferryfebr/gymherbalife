<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'store_name' => 'Nama Usaha (ubah di Pengaturan)',
            'store_address' => '',
            'store_phone' => '',
            'receipt_footer' => 'Terima kasih',
            'receipt_width' => '32',
            'gym_bonus_min_total' => '65000',
            'gym_close_time' => '21:00',
            'gym_bonus_requires_product' => '0',
            'spend_includes_menu' => '0',
            'allow_negative_stock' => '0',
            'ktp_required' => '0',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'updated_at' => now()]
            );
        }
    }
}
