<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Aturan baru: akses gym 1 hari minimal belanja Rp70.000 dalam satu transaksi.
        DB::table('settings')
            ->where('key', 'gym_bonus_min_total')
            ->where('value', '65000')
            ->update(['value' => '70000', 'updated_at' => now()]);

        $exists = DB::table('settings')->where('key', 'gym_monthly_product_keywords')->exists();

        if (! $exists) {
            DB::table('settings')->insert([
                'key' => 'gym_monthly_product_keywords',
                'value' => 'SHAKE, ALOE, TEA, PPP',
                'updated_by' => null,
                'updated_at' => now(),
            ]);
        }

        Cache::forget('settings.gym_bonus_min_total');
        Cache::forget('settings.gym_monthly_product_keywords');
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'gym_bonus_min_total')
            ->where('value', '70000')
            ->update(['value' => '65000', 'updated_at' => now()]);

        DB::table('settings')->where('key', 'gym_monthly_product_keywords')->delete();

        Cache::forget('settings.gym_bonus_min_total');
        Cache::forget('settings.gym_monthly_product_keywords');
    }
};
