<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('paid')->after('payment_method');
            $table->foreignId('shift_id')->nullable()->after('payment_status')
                ->constrained('shifts')->nullOnDelete();
            $table->foreignId('settled_shift_id')->nullable()->after('shift_id')
                ->constrained('shifts')->nullOnDelete();
            $table->timestamp('settled_at')->nullable()->after('paid_at');
            $table->foreignId('settled_by')->nullable()->after('settled_at')
                ->constrained('users')->nullOnDelete();
            $table->index(['payment_status', 'paid_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('settled_by');
            $table->dropConstrainedForeignId('settled_shift_id');
            $table->dropConstrainedForeignId('shift_id');
            $table->dropColumn(['payment_status', 'settled_at']);
        });
    }
};
