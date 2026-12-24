<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Harga diskon manual per produk per aturan diskon (25%, 35%, 42%, 50%).
     *
     * @var array<string, array<int, int>> nama produk (setelah lowercase tanpa simbol) => [persen => harga]
     */
    private array $prices = [
        'F1 SHAKE' => [25 => 485764, 35 => 429786, 42 => 390602, 50 => 345821],
        'F2 MULTIVITAMIN' => [25 => 517177, 35 => 456182, 42 => 413486, 50 => 364691],
        'F3 PPP' => [25 => 453546, 35 => 400044, 42 => 362593, 50 => 319791],
        'NRG INSTANT TEA' => [25 => 298479, 35 => 263270, 42 => 238623, 50 => 210456],
        'HERBAL CONCENTRATE HC HONEY GINGER' => [25 => 454684, 35 => 401060, 42 => 363523, 50 => 320624],
        'GREEN TEA POMEGRANATE' => [25 => 591658, 35 => 521872, 42 => 473022, 50 => 417194],
        'HERBAL ALOE CONT. ORI/MANGO/MANDARIN' => [25 => 444999, 35 => 392518, 42 => 355782, 50 => 313797],
        'NUTRITION ACTIVE' => [25 => 464174, 35 => 409418, 42 => 371089, 50 => 327284],
        'CELL-U-LOSS' => [25 => 271922, 35 => 239854, 42 => 217407, 50 => 191753],
        'HERBALIFELINE 1000' => [25 => 558830, 35 => 492918, 42 => 446779, 50 => 394050],
        'MIXED FIBER APPLE' => [25 => 399378, 35 => 352270, 42 => 319294, 50 => 281607],
        'NITEWORKS' => [25 => 713813, 35 => 629620, 42 => 570684, 50 => 503330],
        'COLLAGEN PLUS POWDER' => [25 => 971833, 35 => 857203, 42 => 776962, 50 => 685259],
        'IMMUNO TURMERIC' => [25 => 457237, 35 => 403302, 42 => 365547, 50 => 322400],
        'IMMU LIFT' => [25 => 536630, 35 => 473471, 42 => 429259, 50 => 378732],
        'SHARPSPEARMINT' => [25 => 148110, 35 => 130660, 42 => 118478, 50 => 95880],
        'H24 RS PRO' => [25 => 1095293, 35 => 960080, 42 => 869843, 50 => 819624],
    ];

    public function up(): void
    {
        Schema::create('product_tier_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('member_tier_id')->constrained('member_tiers')->cascadeOnDelete();
            $table->unsignedBigInteger('price')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'member_tier_id']);
            $table->index('member_tier_id');
        });

        if (! Schema::hasTable('products') || ! Schema::hasTable('member_tiers')) {
            return;
        }

        $tiers = DB::table('member_tiers')->get()
            ->mapWithKeys(fn ($tier) => [(int) round((float) $tier->discount_percent) => $tier->id])
            ->all();

        if ($tiers === []) {
            return;
        }

        $products = DB::table('products')->whereNull('deleted_at')->get();
        $now = now();

        foreach ($this->prices as $name => $priceList) {
            $normalized = $this->normalize($name);
            $product = $products->first(fn ($row) => $this->normalize((string) $row->name) === $normalized
                || in_array($normalized, [
                    'SHARPSPEARMINT' => ['SHARPPEARMINT'],
                    'NRGINSTANTTEA' => ['NRGINSTANTEA'],
                ][$normalized] ?? [], true));

            if ($product === null) {
                continue;
            }

            foreach ($priceList as $percent => $price) {
                if (! isset($tiers[$percent])) {
                    continue;
                }

                DB::table('product_tier_prices')->updateOrInsert(
                    ['product_id' => $product->id, 'member_tier_id' => $tiers[$percent]],
                    ['price' => $price, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_tier_prices');
    }

    private function normalize(string $name): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', $name));
    }
};
