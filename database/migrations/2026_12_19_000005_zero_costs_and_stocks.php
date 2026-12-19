<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('products')->whereNull('deleted_at')->update([
            'cost' => 0,
            'stock' => 0,
            'updated_at' => $now,
        ]);

        DB::table('menus')->whereNull('deleted_at')->update([
            'cost' => 0,
            'stock' => 0,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        // Pengosongan modal dan stok bersifat irreversible.
    }
};
