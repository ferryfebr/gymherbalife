<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_tier_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('from_tier_id')->nullable()
                ->constrained('member_tiers')->nullOnDelete();
            $table->foreignId('to_tier_id')->constrained('member_tiers')->restrictOnDelete();
            $table->string('reason', 20);
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->foreignId('changed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index('customer_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_tier_histories');
    }
};
