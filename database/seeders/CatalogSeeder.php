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
                'name' => 'Herbalife Formula 1 Vanila',
                'description' => 'Minuman nutrisi lengkap rasa vanila untuk sarapan atau pengganti makan.',
                'price' => 395000,
                'cost' => 285000,
                'stock' => 24,
            ],
            [
                'name' => 'Herbalife Formula 1 Cokelat',
                'description' => 'Minuman nutrisi lengkap rasa cokelat, tinggi protein dan serat.',
                'price' => 395000,
                'cost' => 285000,
                'stock' => 18,
            ],
            [
                'name' => 'Herbalife Tea Mix Lemon',
                'description' => 'Teh herbal instan rasa lemon untuk membantu menjaga metabolisme.',
                'price' => 185000,
                'cost' => 132000,
                'stock' => 32,
            ],
            [
                'name' => 'Herbalife Aloe Mango',
                'description' => 'Minuman aloe vera rasa mangga untuk membantu pencernaan.',
                'price' => 175000,
                'cost' => 125000,
                'stock' => 27,
            ],
            [
                'name' => 'Herbalife Protein Powder',
                'description' => 'Tambahan protein tanpa rasa untuk campuran shake atau minuman.',
                'price' => 265000,
                'cost' => 195000,
                'stock' => 15,
            ],
            [
                'name' => 'Herbalife Fiber & Herb',
                'description' => 'Serat dan herbal untuk membantu rasa kenyang dan pencernaan.',
                'price' => 145000,
                'cost' => 98000,
                'stock' => 4,
            ],
        ];

        foreach ($products as $product) {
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
}
