<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 20)->unique();
            $table->string('ktp_photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_member')->default(false);
            $table->foreignId('member_tier_id')->nullable()
                ->constrained('member_tiers')->nullOnDelete();
            $table->unsignedBigInteger('opening_spend')->default(0);
            $table->unsignedBigInteger('lifetime_spend')->default(0);
            $table->date('member_since')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('member_tier_id');
            $table->index('is_member');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
