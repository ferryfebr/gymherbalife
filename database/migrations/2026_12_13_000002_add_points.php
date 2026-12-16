<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('points')->default(0)->after('cost');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('points')->default(0)->after('lifetime_spend');
            $table->unsignedSmallInteger('points_year')->nullable()->after('points');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('points_earned')->default(0)->after('spend_amount');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedInteger('points_earned')->default(0)->after('qty');
        });

        Schema::table('member_tiers', function (Blueprint $table) {
            $table->unsignedInteger('min_points')->default(0)->after('min_spend');
            $table->string('qualification_basis', 20)->default('spend')->after('min_points');
        });
    }

    public function down(): void
    {
        Schema::table('member_tiers', function (Blueprint $table) {
            $table->dropColumn(['min_points', 'qualification_basis']);
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('points_earned');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('points_earned');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['points', 'points_year']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
