<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 32)->unique();
            $table->string('client_token', 64)->unique();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()
                ->constrained('customers')->nullOnDelete();
            $table->string('customer_label', 150)->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('grand_total')->default(0);
            $table->unsignedBigInteger('spend_amount')->default(0);
            $table->string('payment_method', 20);
            $table->unsignedBigInteger('amount_paid')->nullable();
            $table->unsignedBigInteger('change_amount')->default(0);
            $table->foreignId('tier_id_applied')->nullable()
                ->constrained('member_tiers')->nullOnDelete();
            $table->decimal('discount_percent_applied', 5, 2)->default(0);
            $table->boolean('gym_pass_issued')->default(false);
            $table->string('status', 20)->default('completed');
            $table->timestamp('paid_at');
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('paid_at');
            $table->index('status');
            $table->index('customer_id');
            $table->index('cashier_id');
            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
