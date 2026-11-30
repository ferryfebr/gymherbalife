<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('transactions')
            ->whereNull('settled_at')
            ->update([
                'settled_at' => DB::raw('paid_at'),
                'settled_by' => DB::raw('cashier_id'),
            ]);
    }

    public function down(): void
    {
        // Backfill is intentionally irreversible.
    }
};
