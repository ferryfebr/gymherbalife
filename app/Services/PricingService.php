<?php

namespace App\Services;

use App\Enums\ItemType;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function __construct(private readonly SettingService $settings) {}

    /**
     * @param  array<int, array{type: string, id: int, qty: int}>  $items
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
            ->with('tierPrices')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $menus = Menu::query()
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

            $fixedTierPrice = null;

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
                $fixedTierPrice = $product->tierPriceFor($tier?->id);
            } else {
                $menu = $menus->get($id);

                if ($menu === null || ! $menu->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Menu tidak tersedia atau sudah nonaktif.',
                    ]);
                }

                $name = $menu->name;
                $unitPrice = $menu->price;
                $unitCost = $menu->cost;
                $variant = null;
                $addons = [];
                $discountable = true;
                $productId = null;
                $menuId = $menu->id;
                $variantId = null;
                $unitPoints = 0;
            }

            $addonTotal = collect($addons)->sum('price');
            $lineSubtotal = ($unitPrice + $addonTotal) * $qty;
            $isProduct = $type === ItemType::Product;
            $lineBps = 0;

            if ($discountable) {
                if ($isProduct) {
                    $lineBps = ($fixedTierPrice !== null && $fixedTierPrice > 0) ? $tierBps : 0;
                } else {
                    $lineBps = $tierBps;
                }
            }

            if ($isProduct) {
                $discountAmount = ($fixedTierPrice !== null && $fixedTierPrice > 0)
                    ? max(0, ($unitPrice - $fixedTierPrice) * $qty)
                    : 0;
            } else {
                $discountAmount = intdiv($lineSubtotal * $lineBps + 5000, 10000);
            }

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
