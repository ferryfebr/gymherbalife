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
                'description' => 'VP 20,00. Shake nutrisi Formula 1.',
                'price' => 614100,
                'cost' => 334166,
                'stock' => 20,
            ],
            [
                'name' => 'F2 - Multivitamin',
                'description' => 'VP 24,70. Multivitamin Formula 2.',
                'price' => 657300,
                'cost' => 357920,
                'stock' => 15,
            ],
            [
                'name' => 'F3 - PPP',
                'description' => 'VP 17,95. Personal Protein Powder.',
                'price' => 576400,
                'cost' => 313853,
                'stock' => 12,
            ],
            [
                'name' => 'NRG Instan Tea',
                'description' => 'VP 14,75. Teh instan NRG.',
                'price' => 379300,
                'cost' => 206516,
                'stock' => 30,
            ],
            [
                'name' => 'Herbal Concentrate HC Honey Ginger',
                'description' => 'VP 21,50. Herbal Concentrate rasa honey ginger.',
                'price' => 577800,
                'cost' => 314630,
                'stock' => 12,
            ],
            [
                'name' => 'Green Tea Pomegranate',
                'description' => 'VP 28,25. Teh hijau rasa pomegranate.',
                'price' => 751900,
                'cost' => 409368,
                'stock' => 10,
            ],
            [
                'name' => 'Herbal Aloe Cont. Ori/Mango/Mandarin',
                'description' => 'VP 24,95. Herbal Aloe Concentrate varian original, mango, atau mandarin.',
                'price' => 565500,
                'cost' => 307914,
                'stock' => 15,
            ],
            [
                'name' => 'Nutrition Active',
                'description' => 'VP 21,95. Nutrition Active.',
                'price' => 589900,
                'cost' => 321179,
                'stock' => 10,
            ],
            [
                'name' => 'Cell-U-Loss',
                'description' => 'VP 15,75. Cell-U-Loss.',
                'price' => 345600,
                'cost' => 188145,
                'stock' => 15,
            ],
            [
                'name' => 'Herbalifeline 1000',
                'description' => 'VP 25,75. Herbalifeline 1000.',
                'price' => 710100,
                'cost' => 386669,
                'stock' => 8,
            ],
            [
                'name' => 'Mixed Fiber - Apple',
                'description' => 'VP 22,95. Mixed Fiber rasa apple.',
                'price' => 507500,
                'cost' => 276335,
                'stock' => 10,
            ],
            [
                'name' => 'Niteworks',
                'description' => 'VP 29,90. Niteworks.',
                'price' => 907100,
                'cost' => 493950,
                'stock' => 8,
            ],
            [
                'name' => 'Collagen Plus Powder',
                'description' => 'VP 43,55. Collagen Plus Powder.',
                'price' => 1235000,
                'cost' => 672494,
                'stock' => 6,
            ],
            [
                'name' => 'Immunoturmeric',
                'description' => 'VP 22,30. Immunoturmeric.',
                'price' => 561100,
                'cost' => 316406,
                'stock' => 8,
            ],
            [
                'name' => 'ImmuLift',
                'description' => 'VP 26,50. ImmuLift.',
                'price' => 681600,
                'cost' => 371628,
                'stock' => 6,
            ],
            [
                'name' => 'H24 - RS Pro',
                'description' => 'VP 38,00. H24 Rebuild Strength Pro.',
                'price' => 1641800,
                'cost' => 804362,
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
