<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->string('item_type', 20);
            $table->foreignId('product_id')->nullable()
                ->constrained('products')->nullOnDelete();
            $table->foreignId('menu_id')->nullable()
                ->constrained('menus')->nullOnDelete();
            $table->foreignId('menu_option_id')->nullable()
                ->constrained('menu_options')->nullOnDelete();
            $table->string('name_snapshot', 150);
            $table->string('variant_snapshot', 150)->nullable();
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('line_subtotal')->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('line_total')->default(0);
            $table->boolean('is_discountable')->default(false);
            $table->timestamps();

            $table->index('transaction_id');
            $table->index('product_id');
            $table->index('menu_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
