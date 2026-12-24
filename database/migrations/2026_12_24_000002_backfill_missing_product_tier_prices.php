<?php

use App\Support\InnerNutritionPriceList;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_tier_prices') || ! Schema::hasTable('member_tiers') || ! Schema::hasTable('products')) {
            return;
        }

        $tiers = DB::table('member_tiers')->orderBy('level')->get();

        if ($tiers->isEmpty()) {
            return;
        }

        $tierIdByPercent = [];

        foreach (InnerNutritionPriceList::DISCOUNT_PERCENTS as $index => $percent) {
            $tier = $tiers->first(fn ($row) => (int) round((float) $row->discount_percent) === $percent)
                ?? $tiers->first(fn ($row) => (int) $row->level === $index + 1);

            if ($tier !== null) {
                $tierIdByPercent[$percent] = (int) $tier->id;
            }
        }

        $products = DB::table('products')->whereNull('deleted_at')->get();
        $now = now();

        foreach (InnerNutritionPriceList::PRICES as $name => $priceList) {
            $normalized = InnerNutritionPriceList::normalizeName($name);
            $aliases = InnerNutritionPriceList::ALIASES[$normalized] ?? [];
            $product = $products->first(fn ($row) => in_array(
                InnerNutritionPriceList::normalizeName((string) $row->name),
                array_merge([$normalized], $aliases),
                true
            ));

            if ($product === null) {
                continue;
            }

            foreach ($priceList as $percent => $price) {
                $tierId = $tierIdByPercent[$percent] ?? null;

                if ($tierId === null) {
                    continue;
                }

                $existing = DB::table('product_tier_prices')
                    ->where('product_id', $product->id)
                    ->where('member_tier_id', $tierId)
                    ->first();

                if ($existing === null) {
                    DB::table('product_tier_prices')->insert([
                        'product_id' => $product->id,
                        'member_tier_id' => $tierId,
                        'price' => $price,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    continue;
                }

                // Isi hanya baris yang masih kosong/0. Harga yang sudah diubah owner tidak ditimpa.
                if ((int) $existing->price <= 0) {
                    DB::table('product_tier_prices')
                        ->where('id', $existing->id)
                        ->update(['price' => $price, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        // Perbaikan data harga bersifat irreversible.
    }
};
