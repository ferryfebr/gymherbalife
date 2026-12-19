<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'F1 SHAKE',
                'description' => 'VP 23,95. Shake nutrisi Formula 1.',
                'price' => 625710,
                'cost' => 0,
                'points' => 23.95,
                'stock' => 0,
            ],
            [
                'name' => 'F2 MULTIVITAMIN',
                'description' => 'VP 24,70. Multivitamin Formula 2.',
                'price' => 669660,
                'cost' => 0,
                'points' => 24.70,
                'stock' => 0,
            ],
            [
                'name' => 'F3 PPP',
                'description' => 'VP 17,95. Personal Protein Powder.',
                'price' => 587300,
                'cost' => 0,
                'points' => 17.95,
                'stock' => 0,
            ],
            [
                'name' => 'NRG INSTANT TEA',
                'description' => 'VP 14,75. Teh instan NRG.',
                'price' => 386500,
                'cost' => 0,
                'points' => 14.75,
                'stock' => 0,
            ],
            [
                'name' => 'HERBAL CONCENTRATE HC HONEY GINGER',
                'description' => 'VP 21,50. Herbal Concentrate rasa honey ginger.',
                'price' => 588740,
                'cost' => 0,
                'points' => 21.50,
                'stock' => 0,
            ],
            [
                'name' => 'GREEN TEA POMEGRANATE',
                'description' => 'VP 28,25. Teh hijau rasa pomegranate.',
                'price' => 766120,
                'cost' => 0,
                'points' => 28.25,
                'stock' => 0,
            ],
            [
                'name' => 'HERBAL ALOE CONT. ORI/MANGO/MANDARIN',
                'description' => 'VP 24,95. Herbal Aloe Concentrate varian original, mango, atau mandarin.',
                'price' => 576200,
                'cost' => 0,
                'points' => 24.95,
                'stock' => 0,
            ],
            [
                'name' => 'NUTRITION ACTIVE',
                'description' => 'VP 21,95. Nutrition Active.',
                'price' => 601070,
                'cost' => 0,
                'points' => 21.95,
                'stock' => 0,
            ],
            [
                'name' => 'CELL-U-LOSS',
                'description' => 'VP 15,75. Cell-U-Loss.',
                'price' => 352090,
                'cost' => 0,
                'points' => 15.75,
                'stock' => 0,
            ],
            [
                'name' => 'HERBALIFELINE 1000',
                'description' => 'VP 25,75. Herbalifeline 1000.',
                'price' => 723610,
                'cost' => 0,
                'points' => 25.75,
                'stock' => 0,
            ],
            [
                'name' => 'MIXED FIBER APPLE',
                'description' => 'VP 22,95. Mixed Fiber rasa apple.',
                'price' => 517150,
                'cost' => 0,
                'points' => 22.95,
                'stock' => 0,
            ],
            [
                'name' => 'NITEWORKS',
                'description' => 'VP 29,90. Niteworks.',
                'price' => 924300,
                'cost' => 0,
                'points' => 29.90,
                'stock' => 0,
            ],
            [
                'name' => 'COLLAGEN PLUS POWDER',
                'description' => 'VP 43,55. Collagen Plus Powder.',
                'price' => 1258410,
                'cost' => 0,
                'points' => 43.55,
                'stock' => 0,
            ],
            [
                'name' => 'IMMUNO TURMERIC',
                'description' => 'VP 22,30. Immunoturmeric.',
                'price' => 592070,
                'cost' => 0,
                'points' => 22.30,
                'stock' => 0,
            ],
            [
                'name' => 'IMMU LIFT',
                'description' => 'VP 26,50. ImmuLift.',
                'price' => 694530,
                'cost' => 0,
                'points' => 26.50,
                'stock' => 0,
            ],
            [
                'name' => 'SHARPSPEARMINT',
                'description' => 'VP 15,75. Sharpspearmint.',
                'price' => 191760,
                'cost' => 0,
                'points' => 15.75,
                'stock' => 0,
            ],
            [
                'name' => 'H24 RS PRO',
                'description' => 'VP 39,65. H24 Rebuild Strength Pro.',
                'price' => 1370960,
                'cost' => 0,
                'points' => 39.65,
                'stock' => 0,
            ],
        ];

        foreach ($products as $product) {
            Product::withTrashed()->firstOrCreate(
                ['name' => $product['name']],
                $product + ['is_active' => true]
            );
        }

        $menus = [
            ['name' => 'Paket Sarapan', 'description' => 'Shake, teh & aloe.', 'price' => 70000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Paket 10 Hari', 'description' => 'Mix rasa. Rp65.000 per hari.', 'price' => 650000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Smoothies', 'description' => '6 pilihan rasa. Choco, Berry, Vanila, Cookies & Cream, Mint, dan Café Latte.', 'price' => 55000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Power Drink', 'description' => '1 Aloe + 1 Teh.', 'price' => 35000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Fat Killer / Jet Drink', 'description' => '1 Mix + 1 Aloe + 1 Teh.', 'price' => 50000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Beauty Drink', 'description' => '2 Collagen + 1 Aloe.', 'price' => 60000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Nutrisi Jantung', 'description' => '2 NO + 1 Aloe.', 'price' => 65000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Protein Waffle', 'description' => '', 'price' => 63000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Paket Protein Dimsum', 'description' => 'Dengan teh.', 'price' => 65000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Dimsum', 'description' => 'Tanpa teh.', 'price' => 60000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Imunitas Booster', 'description' => '1 Immulift + 1 Aloe.', 'price' => 50000, 'cost' => 0, 'stock' => 0],
            ['name' => 'Sport Nutrition', 'description' => '2 RS Pro.', 'price' => 70000, 'cost' => 0, 'stock' => 0],
            ['name' => 'RS Pro 10 Hari', 'description' => '', 'price' => 700000, 'cost' => 0, 'stock' => 0],
        ];

        foreach ($menus as $menu) {
            Menu::withTrashed()->firstOrCreate(
                ['name' => $menu['name']],
                $menu + ['is_active' => true]
            );
        }
    }
}
