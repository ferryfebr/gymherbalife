<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_item_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_item_id')
                ->constrained('transaction_items')->restrictOnDelete();
            $table->foreignId('menu_option_id')->nullable()
                ->constrained('menu_options')->nullOnDelete();
            $table->string('name_snapshot', 150);
            $table->unsignedBigInteger('price')->default(0);
            $table->timestamps();

            $table->index('transaction_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_item_addons');
    }
};
