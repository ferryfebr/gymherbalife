<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Daftar harga Inner Nutrition Herbalife Indonesia 16 Desember 2026.
     *
     * @var list<array{name: string, description: string, price: int, cost: int, points: float}>
     */
    private array $products = [
        ['name' => 'F1 - Shake', 'description' => 'VP 23,95. Shake nutrisi Formula 1.', 'price' => 625710, 'cost' => 345821, 'points' => 23.95],
        ['name' => 'F2 - Multivitamin', 'description' => 'VP 24,70. Multivitamin Formula 2.', 'price' => 669660, 'cost' => 364691, 'points' => 24.70],
        ['name' => 'F3 - PPP', 'description' => 'VP 17,95. Personal Protein Powder.', 'price' => 587300, 'cost' => 319791, 'points' => 17.95],
        ['name' => 'NRG Instan Tea', 'description' => 'VP 14,75. Teh instan NRG.', 'price' => 386500, 'cost' => 210456, 'points' => 14.75],
        ['name' => 'Herbal Concentrate HC Honey Ginger', 'description' => 'VP 21,50. Herbal Concentrate rasa honey ginger.', 'price' => 588740, 'cost' => 320624, 'points' => 21.50],
        ['name' => 'Green Tea Pomegranate', 'description' => 'VP 28,25. Teh hijau rasa pomegranate.', 'price' => 766120, 'cost' => 417194, 'points' => 28.25],
        ['name' => 'Herbal Aloe Cont. Ori/Mango/Mandarin', 'description' => 'VP 24,95. Herbal Aloe Concentrate varian original, mango, atau mandarin.', 'price' => 576200, 'cost' => 313797, 'points' => 24.95],
        ['name' => 'Nutrition Active', 'description' => 'VP 21,95. Nutrition Active.', 'price' => 601070, 'cost' => 327284, 'points' => 21.95],
        ['name' => 'Cell-U-Loss', 'description' => 'VP 15,75. Cell-U-Loss.', 'price' => 352090, 'cost' => 191753, 'points' => 15.75],
        ['name' => 'Herbalifeline 1000', 'description' => 'VP 25,75. Herbalifeline 1000.', 'price' => 723610, 'cost' => 394050, 'points' => 25.75],
        ['name' => 'Mixed Fiber - Apple', 'description' => 'VP 22,95. Mixed Fiber rasa apple.', 'price' => 517150, 'cost' => 281607, 'points' => 22.95],
        ['name' => 'Niteworks', 'description' => 'VP 29,90. Niteworks.', 'price' => 924300, 'cost' => 503330, 'points' => 29.90],
        ['name' => 'Collagen Plus Powder', 'description' => 'VP 43,55. Collagen Plus Powder.', 'price' => 1258410, 'cost' => 685259, 'points' => 43.55],
        ['name' => 'Immunoturmeric', 'description' => 'VP 22,30. Immunoturmeric.', 'price' => 592070, 'cost' => 322400, 'points' => 22.30],
        ['name' => 'ImmuLift', 'description' => 'VP 26,50. ImmuLift.', 'price' => 694530, 'cost' => 378732, 'points' => 26.50],
        ['name' => 'Sharppearmint', 'description' => 'VP 15,75. Sharppearmint.', 'price' => 151790, 'cost' => 81922, 'points' => 15.75],
        ['name' => 'H24 - RS Pro', 'description' => 'VP 39,65. H24 Rebuild Strength Pro.', 'price' => 1370960, 'cost' => 819624, 'points' => 39.65],
    ];

    public function up(): void
    {
        $hasAnyProduct = DB::table('products')->exists();

        foreach ($this->products as $product) {
            $existing = DB::table('products')->where('name', $product['name'])->first();

            if ($existing !== null) {
                $update = [
                    'price' => $product['price'],
                    'cost' => $product['cost'],
                    'points' => $product['points'],
                    'updated_at' => now(),
                ];

                $description = (string) ($existing->description ?? '');

                if ($description === '' || preg_match('/^VP\s/i', $description) === 1) {
                    $update['description'] = $product['description'];
                }

                DB::table('products')->where('id', $existing->id)->update($update);

                continue;
            }

            if (! $hasAnyProduct || $product['name'] !== 'Sharppearmint') {
                continue;
            }

            $now = now();

            DB::table('products')->insert([
                'public_id' => (string) Str::ulid(),
                'name' => $product['name'],
                'description' => $product['description'],
                'price' => $product['price'],
                'cost' => $product['cost'],
                'points' => $product['points'],
                'stock' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Data migration harga bersifat irreversible.
    }
};
