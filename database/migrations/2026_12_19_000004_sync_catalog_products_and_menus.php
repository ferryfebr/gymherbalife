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
        ['name' => 'F1 SHAKE', 'description' => 'VP 23,95. Shake nutrisi Formula 1.', 'price' => 625710, 'cost' => 345821, 'points' => 23.95],
        ['name' => 'F2 MULTIVITAMIN', 'description' => 'VP 24,70. Multivitamin Formula 2.', 'price' => 669660, 'cost' => 364691, 'points' => 24.70],
        ['name' => 'F3 PPP', 'description' => 'VP 17,95. Personal Protein Powder.', 'price' => 587300, 'cost' => 319791, 'points' => 17.95],
        ['name' => 'NRG INSTANT TEA', 'description' => 'VP 14,75. Teh instan NRG.', 'price' => 386500, 'cost' => 210456, 'points' => 14.75],
        ['name' => 'HERBAL CONCENTRATE HC HONEY GINGER', 'description' => 'VP 21,50. Herbal Concentrate rasa honey ginger.', 'price' => 588740, 'cost' => 320624, 'points' => 21.50],
        ['name' => 'GREEN TEA POMEGRANATE', 'description' => 'VP 28,25. Teh hijau rasa pomegranate.', 'price' => 766120, 'cost' => 417194, 'points' => 28.25],
        ['name' => 'HERBAL ALOE CONT. ORI/MANGO/MANDARIN', 'description' => 'VP 24,95. Herbal Aloe Concentrate varian original, mango, atau mandarin.', 'price' => 576200, 'cost' => 313797, 'points' => 24.95],
        ['name' => 'NUTRITION ACTIVE', 'description' => 'VP 21,95. Nutrition Active.', 'price' => 601070, 'cost' => 327284, 'points' => 21.95],
        ['name' => 'CELL-U-LOSS', 'description' => 'VP 15,75. Cell-U-Loss.', 'price' => 352090, 'cost' => 191753, 'points' => 15.75],
        ['name' => 'HERBALIFELINE 1000', 'description' => 'VP 25,75. Herbalifeline 1000.', 'price' => 723610, 'cost' => 394050, 'points' => 25.75],
        ['name' => 'MIXED FIBER APPLE', 'description' => 'VP 22,95. Mixed Fiber rasa apple.', 'price' => 517150, 'cost' => 281607, 'points' => 22.95],
        ['name' => 'NITEWORKS', 'description' => 'VP 29,90. Niteworks.', 'price' => 924300, 'cost' => 503330, 'points' => 29.90],
        ['name' => 'COLLAGEN PLUS POWDER', 'description' => 'VP 43,55. Collagen Plus Powder.', 'price' => 1258410, 'cost' => 685259, 'points' => 43.55],
        ['name' => 'IMMUNO TURMERIC', 'description' => 'VP 22,30. Immunoturmeric.', 'price' => 592070, 'cost' => 322400, 'points' => 22.30],
        ['name' => 'IMMU LIFT', 'description' => 'VP 26,50. ImmuLift.', 'price' => 694530, 'cost' => 378732, 'points' => 26.50],
        ['name' => 'SHARPSPEARMINT', 'description' => 'VP 15,75. Sharpspearmint.', 'price' => 191760, 'cost' => 95880, 'points' => 15.75],
        ['name' => 'H24 RS PRO', 'description' => 'VP 39,65. H24 Rebuild Strength Pro.', 'price' => 1370960, 'cost' => 819624, 'points' => 39.65],
    ];

    /**
     * Daftar menu Darling Team.
     *
     * @var list<array{name: string, description: string, price: int, cost: int, stock: int}>
     */
    private array $menus = [
        ['name' => 'Paket Sarapan', 'description' => 'Shake, teh & aloe.', 'price' => 70000, 'cost' => 36150, 'stock' => 20],
        ['name' => 'Paket 10 Hari', 'description' => 'Mix rasa. Rp65.000 per hari.', 'price' => 650000, 'cost' => 361500, 'stock' => 20],
        ['name' => 'Smoothies', 'description' => '6 pilihan rasa. Choco, Berry, Vanila, Cookies & Cream, Mint, dan Café Latte.', 'price' => 55000, 'cost' => 27500, 'stock' => 20],
        ['name' => 'Power Drink', 'description' => '1 Aloe + 1 Teh.', 'price' => 35000, 'cost' => 16850, 'stock' => 20],
        ['name' => 'Fat Killer / Jet Drink', 'description' => '1 Mix + 1 Aloe + 1 Teh.', 'price' => 50000, 'cost' => 26240, 'stock' => 20],
        ['name' => 'Beauty Drink', 'description' => '2 Collagen + 1 Aloe.', 'price' => 60000, 'cost' => 36200, 'stock' => 20],
        ['name' => 'Nutrisi Jantung', 'description' => '2 NO + 1 Aloe.', 'price' => 65000, 'cost' => 46905, 'stock' => 20],
        ['name' => 'Protein Waffle', 'description' => '', 'price' => 63000, 'cost' => 43421, 'stock' => 20],
        ['name' => 'Paket Protein Dimsum', 'description' => 'Dengan teh.', 'price' => 65000, 'cost' => 40250, 'stock' => 20],
        ['name' => 'Dimsum', 'description' => 'Tanpa teh.', 'price' => 60000, 'cost' => 31724, 'stock' => 20],
        ['name' => 'Imunitas Booster', 'description' => '1 Immulift + 1 Aloe.', 'price' => 50000, 'cost' => 24125, 'stock' => 20],
        ['name' => 'Sport Nutrition', 'description' => '2 RS Pro.', 'price' => 70000, 'cost' => 48982, 'stock' => 20],
        ['name' => 'RS Pro 10 Hari', 'description' => '', 'price' => 700000, 'cost' => 489820, 'stock' => 20],
    ];

    /**
     * Nama lama (setelah dinormalisasi) yang perlu dipetakan ke nama katalog baru.
     *
     * @var array<string, list<string>>
     */
    private array $legacyAliases = [
        'NRGINSTANTTEA' => ['NRGINSTANTEA'],
        'SHARPSPEARMINT' => ['SHARPPEARMINT'],
    ];

    public function up(): void
    {
        $hasExistingData = DB::table('products')->exists()
            || DB::table('menus')->exists()
            || DB::table('transactions')->exists();

        $this->syncProducts($hasExistingData);
        $this->syncMenus($hasExistingData);
    }

    public function down(): void
    {
        // Sinkronisasi katalog bersifat irreversible.
    }

    private function syncProducts(bool $allowInsert): void
    {
        $existing = DB::table('products')->whereNull('deleted_at')->get();
        $now = now();

        foreach ($this->products as $product) {
            $match = $this->findMatch($existing, $product['name']);

            if ($match !== null) {
                $update = [
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'cost' => $product['cost'],
                    'points' => $product['points'],
                    'updated_at' => $now,
                ];

                $description = (string) ($match->description ?? '');

                if ($description === '' || preg_match('/^VP\s/i', $description) === 1) {
                    $update['description'] = $product['description'];
                }

                DB::table('products')->where('id', $match->id)->update($update);

                continue;
            }

            if (! $allowInsert) {
                continue;
            }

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

    private function syncMenus(bool $allowInsert): void
    {
        $existing = DB::table('menus')->whereNull('deleted_at')->get();
        $now = now();

        foreach ($this->menus as $menu) {
            $match = $this->findMatch($existing, $menu['name']);

            if ($match !== null) {
                DB::table('menus')->where('id', $match->id)->update([
                    'name' => $menu['name'],
                    'description' => $menu['description'],
                    'price' => $menu['price'],
                    'cost' => $menu['cost'],
                    'stock' => (int) ($match->stock ?? 0) > 0 ? (int) $match->stock : $menu['stock'],
                    'updated_at' => $now,
                ]);

                continue;
            }

            if (! $allowInsert) {
                continue;
            }

            DB::table('menus')->insert([
                'public_id' => (string) Str::ulid(),
                'name' => $menu['name'],
                'description' => $menu['description'],
                'price' => $menu['price'],
                'cost' => $menu['cost'],
                'stock' => $menu['stock'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function findMatch($existing, string $name): ?object
    {
        $normalized = $this->normalize($name);
        $candidates = array_merge([$normalized], $this->legacyAliases[$normalized] ?? []);

        return $existing->first(
            fn (object $row) => in_array($this->normalize((string) $row->name), $candidates, true)
        );
    }

    private function normalize(string $name): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', $name));
    }
};
