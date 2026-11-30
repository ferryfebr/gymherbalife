<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedBigInteger('cost_price')->default(0)->after('unit_price');
        });

        Schema::table('transaction_item_addons', function (Blueprint $table) {
            $table->unsignedBigInteger('cost_price')->default(0)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });

        Schema::table('transaction_item_addons', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
    }
};
