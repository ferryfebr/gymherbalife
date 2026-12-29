<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\ProductPriceRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\ProductStockRequest;
use App\Models\MemberTier;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\SettingService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, SettingService $settings): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'low_stock' => ['nullable', 'boolean'],
        ]);

        $threshold = $settings->integer('low_stock_threshold');

        $products = Product::query()
            ->when($filters['q'] ?? null, fn ($query, $value) => $query->search($value))
            ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock($threshold))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'filters' => $filters,
            'lowStockCount' => Product::query()->lowStock($threshold)->count(),
            'lowStockThreshold' => $threshold,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product,
            'tiers' => MemberTier::query()->orderBy('level')->get(),
            'tierPrices' => collect(),
        ]);
    }

    public function prices(): View
    {
        return view('admin.products.prices', [
            'products' => Product::query()
                ->with('tierPrices')
                ->orderBy('name')
                ->get(),
            'tiers' => MemberTier::query()->orderBy('level')->get(),
        ]);
    }

    public function updatePrices(ProductPriceRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $tierIds = MemberTier::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($data, $tierIds, $logger) {
            $details = [];

            foreach ($data['rows'] as $row) {
                $product = Product::query()->findOrFail((int) $row['id']);
                $before = $product->only(['cost', 'price', 'points']);
                $beforeTierPrices = $this->tierPriceSnapshot($product);

                $product->update([
                    'cost' => (int) $row['cost'],
                    'price' => (int) $row['price'],
                    'points' => $row['points'],
                ]);

                foreach ($tierIds as $tierId) {
                    $value = $row['tier_prices'][$tierId] ?? null;

                    if ($value === null || $value === '' || (int) $value === 0) {
                        $product->tierPrices()->where('member_tier_id', $tierId)->delete();

                        continue;
                    }

                    $product->tierPrices()->updateOrCreate(
                        ['member_tier_id' => $tierId],
                        ['price' => (int) $value]
                    );
                }

                $after = $product->fresh()->only(['cost', 'price', 'points']);
                $afterTierPrices = $this->tierPriceSnapshot($product);
                $parts = [];

                foreach (['cost' => 'HPP', 'price' => 'Harga Jual', 'points' => 'VP'] as $field => $label) {
                    if ((string) $before[$field] !== (string) $after[$field]) {
                        $parts[] = $label.' '.(in_array($field, ['cost', 'price'], true)
                            ? 'Rp '.number_format((int) $before[$field], 0, ',', '.').' → Rp '.number_format((int) $after[$field], 0, ',', '.')
                            : $before[$field].' → '.$after[$field]);
                    }
                }

                foreach ($afterTierPrices as $label => $newPrice) {
                    $oldPrice = $beforeTierPrices[$label] ?? null;

                    if ((string) $oldPrice !== (string) $newPrice) {
                        $parts[] = 'Harga '.$label.' '.(($oldPrice ?? 0) > 0
                            ? 'Rp '.number_format((int) $oldPrice, 0, ',', '.')
                            : '-').' → '.(($newPrice ?? 0) > 0
                            ? 'Rp '.number_format((int) $newPrice, 0, ',', '.')
                            : '-');
                    }
                }

                foreach ($beforeTierPrices as $label => $oldPrice) {
                    if (! array_key_exists($label, $afterTierPrices)) {
                        $parts[] = 'Harga '.$label.' Rp '.number_format((int) $oldPrice, 0, ',', '.').' → -';
                    }
                }

                if ($parts !== []) {
                    $details[] = $product->name.': '.implode(', ', $parts);
                }
            }

            $logger->log('product.prices_updated', null, 'Daftar harga produk diperbarui', [
                'details' => $details,
            ]);
        });

        return redirect()
            ->route('admin.products.prices')
            ->with('status', 'Daftar harga berhasil disimpan.');
    }

    public function store(
        ProductRequest $request,
        StockService $stock,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $initialStock = (int) $data['stock'];
        $tierPrices = $data['tier_prices'] ?? null;
        unset($data['stock'], $data['tier_prices']);
        $data['is_active'] = $request->boolean('is_active');

        $product = DB::transaction(function () use ($data, $initialStock, $tierPrices, $request, $stock, $logger) {
            $product = Product::create($data + ['stock' => 0]);

            if ($tierPrices !== null) {
                $this->syncTierPrices($product, $tierPrices);
            }

            if ($initialStock > 0) {
                $stock->adjust(
                    $product,
                    $initialStock,
                    'Stok awal',
                    $request->user(),
                    StockMovementType::In
                );
            }

            $logger->log('product.created', $product, "Produk {$product->name} dibuat", [
                'name' => $product->name,
                'price' => $product->price,
                'cost' => $product->cost,
                'stock' => $initialStock,
            ]);

            return $product;
        });

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Produk {$product->name} berhasil dibuat.");
    }

    public function edit(Product $product, SettingService $settings): View
    {
        $product->load([
            'tierPrices',
            'stockMovements' => fn ($query) => $query->latest('created_at')->latest('id')->limit(25),
        ]);

        return view('admin.products.edit', [
            'product' => $product,
            'tiers' => MemberTier::query()->orderBy('level')->get(),
            'tierPrices' => $product->tierPrices->keyBy('member_tier_id'),
            'lowStockThreshold' => $settings->integer('low_stock_threshold'),
        ]);
    }

    public function adjustStock(
        ProductStockRequest $request,
        Product $product,
        StockService $stock,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $qty = (int) $data['qty'] * ($data['direction'] === 'out' ? -1 : 1);

        $movement = $stock->adjust(
            $product,
            $qty,
            $data['note'],
            $request->user(),
            $data['direction'] === 'out' ? StockMovementType::Adjustment : StockMovementType::In
        );

        $logger->log('stock.adjusted', $product, "Stok produk {$product->name} disesuaikan", [
            'qty' => $movement->qty,
            'stock_after' => $movement->stock_after,
            'note' => $data['note'],
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Stok {$product->name} berhasil disesuaikan.");
    }

    public function update(
        ProductRequest $request,
        Product $product,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $tierPrices = $data['tier_prices'] ?? null;
        unset($data['stock'], $data['tier_prices']);
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($product, $data, $tierPrices, $logger) {
            $product->load('tierPrices');
            $before = $product->only(['name', 'description', 'price', 'cost', 'points', 'is_active']);
            $beforeTierPrices = $this->tierPriceSnapshot($product);

            $product->update($data);

            if ($tierPrices !== null) {
                $this->syncTierPrices($product, $tierPrices);
            }

            $product->refresh()->load('tierPrices');
            $after = $product->only(['name', 'description', 'price', 'cost', 'points', 'is_active']);
            $changes = [];

            foreach ($after as $field => $value) {
                if ((string) ($before[$field] ?? '') !== (string) ($value ?? '')) {
                    $changes[$field] = ['old' => $before[$field] ?? null, 'new' => $value];
                }
            }

            $afterTierPrices = $this->tierPriceSnapshot($product);

            foreach (array_unique(array_merge(array_keys($beforeTierPrices), array_keys($afterTierPrices))) as $label) {
                $oldPrice = $beforeTierPrices[$label] ?? 0;
                $newPrice = $afterTierPrices[$label] ?? 0;

                if ((int) $oldPrice !== (int) $newPrice) {
                    $changes['tier_price:'.$label] = ['old' => $oldPrice, 'new' => $newPrice];
                }
            }

            $logger->log('product.updated', $product, "Produk {$product->name} diubah", [
                'name' => $product->name,
                'changes' => $changes,
            ]);
        });

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product, ActivityLogger $logger): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        $logger->log('product.deleted', $product, "Produk {$name} dihapus", ['name' => $name]);

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil dihapus.');
    }

    /**
     * @return array<string, int>
     */
    private function tierPriceSnapshot(Product $product): array
    {
        $tiers = MemberTier::query()->get(['id', 'discount_percent'])->keyBy('id');
        $snapshot = [];

        foreach ($product->tierPrices()->get() as $tierPrice) {
            $tier = $tiers->get($tierPrice->member_tier_id);

            if ($tier === null) {
                continue;
            }

            $snapshot[$tier->percentLabel()] = (int) $tierPrice->price;
        }

        return $snapshot;
    }

    /**
     * @param  array<int|string, mixed>  $tierPrices
     */
    private function syncTierPrices(Product $product, array $tierPrices): void
    {
        $validTierIds = MemberTier::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($tierPrices as $tierId => $price) {
            $tierId = (int) $tierId;

            if (! in_array($tierId, $validTierIds, true)) {
                continue;
            }

            if ($price === null || $price === '' || (int) $price === 0) {
                $product->tierPrices()->where('member_tier_id', $tierId)->delete();

                continue;
            }

            $product->tierPrices()->updateOrCreate(
                ['member_tier_id' => $tierId],
                ['price' => (int) $price]
            );
        }
    }
}
