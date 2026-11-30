<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedInteger('level')->unique();
            $table->unsignedBigInteger('min_spend')->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
            $table->index('min_spend');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_tiers');
    }
};
