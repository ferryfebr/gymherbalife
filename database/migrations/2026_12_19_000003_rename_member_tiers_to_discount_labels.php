<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('member_tiers')
            ->select(['id', 'discount_percent'])
            ->orderBy('id')
            ->chunkById(100, function ($tiers) {
                foreach ($tiers as $tier) {
                    DB::table('member_tiers')
                        ->where('id', $tier->id)
                        ->update(['name' => $this->labelFor((float) $tier->discount_percent)]);
                }
            });
    }

    public function down(): void
    {
        DB::table('member_tiers')
            ->select(['id', 'level'])
            ->orderBy('id')
            ->chunkById(100, function ($tiers) {
                foreach ($tiers as $tier) {
                    DB::table('member_tiers')
                        ->where('id', $tier->id)
                        ->update(['name' => 'Tier '.$tier->level]);
                }
            });
    }

    private function labelFor(float $percent): string
    {
        $formatted = number_format($percent, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return 'Diskon '.$formatted.'%';
    }
};
