<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('points', 12, 2)->default(0)->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('points', 12, 2)->default(0)->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('points_earned', 12, 2)->default(0)->change();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->decimal('points_earned', 12, 2)->default(0)->change();
        });

        Schema::table('member_tiers', function (Blueprint $table) {
            $table->decimal('min_points', 12, 2)->default(0)->change();
        });

        DB::table('products')
            ->select(['id', 'description'])
            ->orderBy('id')
            ->chunkById(100, function ($products) {
                foreach ($products as $product) {
                    if (preg_match('/VP\s*([0-9]+(?:[.,][0-9]+)?)/i', (string) $product->description, $matches) !== 1) {
                        continue;
                    }

                    DB::table('products')
                        ->where('id', $product->id)
                        ->update(['points' => round((float) str_replace(',', '.', $matches[1]), 2)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('member_tiers', function (Blueprint $table) {
            $table->unsignedInteger('min_points')->default(0)->change();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedInteger('points_earned')->default(0)->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('points_earned')->default(0)->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('points')->default(0)->change();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('points')->default(0)->change();
        });
    }
};
