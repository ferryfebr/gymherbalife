<?php

namespace Database\Seeders;

use App\Enums\MenuOptionKind;
use App\Models\Menu;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'F1 - Shake',
                'description' => 'VP 23,95. Shake nutrisi Formula 1.',
                'price' => 625710,
                'cost' => 345821,
                'stock' => 20,
            ],
            [
                'name' => 'F2 - Multivitamin',
                'description' => 'VP 24,70. Multivitamin Formula 2.',
                'price' => 669660,
                'cost' => 364691,
                'stock' => 15,
            ],
            [
                'name' => 'F3 - PPP',
                'description' => 'VP 17,95. Personal Protein Powder.',
                'price' => 587300,
                'cost' => 319791,
                'stock' => 12,
            ],
            [
                'name' => 'NRG Instan Tea',
                'description' => 'VP 14,75. Teh instan NRG.',
                'price' => 386500,
                'cost' => 210456,
                'stock' => 30,
            ],
            [
                'name' => 'Herbal Concentrate HC Honey Ginger',
                'description' => 'VP 21,50. Herbal Concentrate rasa honey ginger.',
                'price' => 588740,
                'cost' => 320624,
                'stock' => 12,
            ],
            [
                'name' => 'Green Tea Pomegranate',
                'description' => 'VP 28,25. Teh hijau rasa pomegranate.',
                'price' => 766120,
                'cost' => 417194,
                'stock' => 10,
            ],
            [
                'name' => 'Herbal Aloe Cont. Ori/Mango/Mandarin',
                'description' => 'VP 24,95. Herbal Aloe Concentrate varian original, mango, atau mandarin.',
                'price' => 576200,
                'cost' => 313797,
                'stock' => 15,
            ],
            [
                'name' => 'Nutrition Active',
                'description' => 'VP 21,95. Nutrition Active.',
                'price' => 601070,
                'cost' => 327284,
                'stock' => 10,
            ],
            [
                'name' => 'Cell-U-Loss',
                'description' => 'VP 15,75. Cell-U-Loss.',
                'price' => 352090,
                'cost' => 191753,
                'stock' => 15,
            ],
            [
                'name' => 'Herbalifeline 1000',
                'description' => 'VP 25,75. Herbalifeline 1000.',
                'price' => 723610,
                'cost' => 394050,
                'stock' => 8,
            ],
            [
                'name' => 'Mixed Fiber - Apple',
                'description' => 'VP 22,95. Mixed Fiber rasa apple.',
                'price' => 517150,
                'cost' => 281607,
                'stock' => 10,
            ],
            [
                'name' => 'Niteworks',
                'description' => 'VP 29,90. Niteworks.',
                'price' => 924300,
                'cost' => 503330,
                'stock' => 8,
            ],
            [
                'name' => 'Collagen Plus Powder',
                'description' => 'VP 43,55. Collagen Plus Powder.',
                'price' => 1258410,
                'cost' => 685259,
                'stock' => 6,
            ],
            [
                'name' => 'Immunoturmeric',
                'description' => 'VP 22,30. Immunoturmeric.',
                'price' => 592070,
                'cost' => 322400,
                'stock' => 8,
            ],
            [
                'name' => 'ImmuLift',
                'description' => 'VP 26,50. ImmuLift.',
                'price' => 694530,
                'cost' => 378732,
                'stock' => 6,
            ],
            [
                'name' => 'Sharppearmint',
                'description' => 'VP 15,75. Sharppearmint.',
                'price' => 151790,
                'cost' => 81922,
                'stock' => 10,
            ],
            [
                'name' => 'H24 - RS Pro',
                'description' => 'VP 39,65. H24 Rebuild Strength Pro.',
                'price' => 1370960,
                'cost' => 819624,
                'stock' => 4,
            ],
        ];

        foreach ($products as $product) {
            $product['points'] = $this->pointsFromDescription($product['description']);

            Product::withTrashed()->firstOrCreate(
                ['name' => $product['name']],
                $product + ['is_active' => true]
            );
        }

        $menus = [
            [
                'name' => 'Shake Vanila',
                'description' => 'Shake Herbalife rasa vanila, cocok untuk sarapan cepat.',
                'options' => [
                    [MenuOptionKind::Variant, 'Regular', 28000, 17000],
                    [MenuOptionKind::Variant, 'Large', 35000, 21000],
                    [MenuOptionKind::Addon, 'Extra Protein', 8000, 5000],
                    [MenuOptionKind::Addon, 'Tambah Es', 2000, 500],
                ],
            ],
            [
                'name' => 'Teh Herbal Lemon',
                'description' => 'Teh herbal lemon hangat atau dingin.',
                'options' => [
                    [MenuOptionKind::Variant, 'Hangat', 15000, 7000],
                    [MenuOptionKind::Variant, 'Dingin', 18000, 8000],
                    [MenuOptionKind::Addon, 'Tambah Madu', 3000, 1500],
                ],
            ],
        ];

        foreach ($menus as $menuData) {
            $menu = Menu::withTrashed()->firstOrCreate(
                ['name' => $menuData['name']],
                ['description' => $menuData['description'], 'is_active' => true]
            );

            foreach ($menuData['options'] as $index => [$kind, $name, $price, $cost]) {
                $menu->options()->firstOrCreate(
                    ['kind' => $kind, 'name' => $name],
                    [
                        'price' => $price,
                        'cost' => $cost,
                        'is_active' => true,
                        'sort_order' => $index,
                    ]
                );
            }
        }
    }

    private function pointsFromDescription(string $description): float
    {
        if (preg_match('/VP\s*([0-9]+(?:[.,][0-9]+)?)/i', $description, $matches) !== 1) {
            return 0.0;
        }

        return round((float) str_replace(',', '.', $matches[1]), 2);
    }
}
