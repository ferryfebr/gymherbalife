<?php

namespace App\Services;

use App\Enums\ItemType;
use App\Enums\MenuOptionKind;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function __construct(private readonly SettingService $settings) {}

    /**
     * @param  array<int, array{type: string, id: int, qty: int, variant_id?: int|null, addon_ids?: array<int, int>}>  $items
     * @return array<string, mixed>
     */
    public function price(array $items, ?Customer $customer): array
    {
        $customer?->loadMissing('memberTier');
        $tier = $customer !== null && $customer->is_member ? $customer->memberTier : null;
        $tierBps = $this->percentToBps($tier?->discount_percent ?? '0');

        $productIds = collect($items)
            ->filter(fn (array $item) => ($item['type'] ?? null) === ItemType::Product->value)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $menuIds = collect($items)
            ->filter(fn (array $item) => ($item['type'] ?? null) === ItemType::Menu->value)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $menus = Menu::query()
            ->with(['options' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->whereIn('id', $menuIds)
            ->get()
            ->keyBy('id');

        $pricedItems = [];
        $subtotal = 0;
        $discountTotal = 0;
        $grandTotal = 0;
        $productSpend = 0;
        $menuSpend = 0;
        $pointsEarned = 0;

        foreach ($items as $item) {
            $type = ItemType::tryFrom((string) ($item['type'] ?? ''));
            $qty = (int) ($item['qty'] ?? 0);
            $id = (int) ($item['id'] ?? 0);

            if ($type === null || $qty < 1 || $qty > 999) {
                throw ValidationException::withMessages([
                    'items' => 'Item transaksi tidak valid.',
                ]);
            }

            if ($type === ItemType::Product) {
                $product = $products->get($id);

                if ($product === null || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk tidak tersedia atau sudah nonaktif.',
                    ]);
                }

                $name = $product->name;
                $unitPrice = $product->price;
                $unitCost = $product->cost;
                $variant = null;
                $addons = [];
                $discountable = true;
                $productId = $product->id;
                $menuId = null;
                $variantId = null;
                $unitPoints = (float) $product->points;
            } else {
                $menu = $menus->get($id);

                if ($menu === null || ! $menu->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Menu tidak tersedia atau sudah nonaktif.',
                    ]);
                }

                $activeOptions = $menu->options->where('is_active', true)->values();
                $variantIdInput = isset($item['variant_id']) ? (int) $item['variant_id'] : null;

                $variant = $variantIdInput === null
                    ? null
                    : $activeOptions->first(fn (MenuOption $option) => $option->id === $variantIdInput
                        && $option->kind === MenuOptionKind::Variant);

                if ($variant === null) {
                    throw ValidationException::withMessages([
                        'items' => "Pilih varian aktif untuk menu {$menu->name}.",
                    ]);
                }

                $addonIds = collect($item['addon_ids'] ?? [])
                    ->map(fn ($addonId) => (int) $addonId)
                    ->unique()
                    ->values();

                $addons = $addonIds->map(function (int $addonId) use ($activeOptions, $menu) {
                    $addon = $activeOptions->first(fn (MenuOption $option) => $option->id === $addonId
                        && $option->kind === MenuOptionKind::Addon);

                    if ($addon === null) {
                        throw ValidationException::withMessages([
                            'items' => "Add-on tidak valid untuk menu {$menu->name}.",
                        ]);
                    }

                    return [
                        'menu_option_id' => $addon->id,
                        'name_snapshot' => $addon->name,
                        'price' => $addon->price,
                        'cost_price' => $addon->cost,
                    ];
                })->all();

                $name = $menu->name;
                $unitPrice = $variant->price;
                $unitCost = $variant->cost;
                $discountable = false;
                $productId = null;
                $menuId = $menu->id;
                $variantId = $variant->id;
                $unitPoints = 0;
            }

            $addonTotal = collect($addons)->sum('price');
            $lineSubtotal = ($unitPrice + $addonTotal) * $qty;
            $lineBps = $discountable ? $tierBps : 0;
            $discountAmount = intdiv($lineSubtotal * $lineBps + 5000, 10000);

            if ($discountAmount > $lineSubtotal) {
                $discountAmount = $lineSubtotal;
            }

            $lineTotal = $lineSubtotal - $discountAmount;
            $linePoints = round($unitPoints * $qty, 2);

            $pricedItems[] = [
                'item_type' => $type->value,
                'product_id' => $productId,
                'menu_id' => $menuId,
                'menu_option_id' => $variantId,
                'name_snapshot' => $name,
                'variant_snapshot' => $variant?->name,
                'unit_price' => $unitPrice,
                'cost_price' => $unitCost,
                'qty' => $qty,
                'points_earned' => $linePoints,
                'line_subtotal' => $lineSubtotal,
                'discount_percent' => $this->bpsToPercent($lineBps),
                'discount_amount' => $discountAmount,
                'line_total' => $lineTotal,
                'is_discountable' => $discountable,
                'addons' => $addons,
            ];

            $subtotal += $lineSubtotal;
            $discountTotal += $discountAmount;
            $grandTotal += $lineTotal;
            $pointsEarned = round($pointsEarned + $linePoints, 2);

            if ($type === ItemType::Product) {
                $productSpend += $lineTotal;
            } else {
                $menuSpend += $lineTotal;
            }
        }

        $spendAmount = $productSpend;

        if ($this->settings->boolean('spend_includes_menu')) {
            $spendAmount += $menuSpend;
        }

        return [
            'items' => $pricedItems,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'grand_total' => $grandTotal,
            'spend_amount' => $spendAmount,
            'points_earned' => $pointsEarned,
            'tier_id' => $tier?->id,
            'discount_percent' => $this->bpsToPercent($tierBps),
        ];
    }

    private function percentToBps(string|int|float $percent): int
    {
        return (int) round(((float) $percent) * 100);
    }

    private function bpsToPercent(int $bps): string
    {
        return intdiv($bps, 100).'.'.str_pad((string) ($bps % 100), 2, '0', STR_PAD_LEFT);
    }
}
