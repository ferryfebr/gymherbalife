<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'receipt_width')
            ->where('value', '32')
            ->whereNull('updated_by')
            ->update([
                'value' => '48',
                'updated_at' => now(),
            ]);

        Cache::forget('settings.receipt_width');
    }

    public function down(): void
    {
        // Data migration is intentionally irreversible.
    }
};
