<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->default(0)->after('description');
            $table->unsignedBigInteger('cost')->default(0)->after('price');
            $table->integer('stock')->default(0)->after('cost');
        });

        if (! Schema::hasTable('menu_options')) {
            return;
        }

        DB::table('menus')
            ->select(['id', 'price'])
            ->orderBy('id')
            ->chunkById(100, function ($menus) {
                foreach ($menus as $menu) {
                    if ((int) $menu->price > 0) {
                        continue;
                    }

                    $variant = DB::table('menu_options')
                        ->where('menu_id', $menu->id)
                        ->where('kind', 'variant')
                        ->orderByDesc('is_active')
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->first();

                    if ($variant === null) {
                        continue;
                    }

                    DB::table('menus')->where('id', $menu->id)->update([
                        'price' => (int) $variant->price,
                        'cost' => (int) ($variant->cost ?? 0),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['price', 'cost', 'stock']);
        });
    }
};
