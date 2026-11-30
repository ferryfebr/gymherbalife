<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gym_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->unique()
                ->constrained('transactions')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()
                ->constrained('customers')->nullOnDelete();
            $table->string('holder_label', 150)->nullable();
            $table->date('valid_date');
            $table->dateTime('expires_at');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['valid_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_passes');
    }
};
