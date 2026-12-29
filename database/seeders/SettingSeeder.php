<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'store_name' => 'Amy Bugar Fitness Club',
            'store_address' => '',
            'store_phone' => '',
            'receipt_footer' => 'Terima kasih',
            'receipt_width' => '48',
            'gym_bonus_min_total' => '70000',
            'gym_close_time' => '21:00',
            'gym_bonus_requires_product' => '0',
            'gym_monthly_product_keywords' => 'SHAKE, ALOE, TEA, PPP',
            'spend_includes_menu' => '0',
            'low_stock_threshold' => '5',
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
