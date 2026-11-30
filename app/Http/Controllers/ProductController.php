<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\ProductStockRequest;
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
        ]);
    }

    public function store(
        ProductRequest $request,
        StockService $stock,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $initialStock = (int) $data['stock'];
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');

        $product = DB::transaction(function () use ($data, $initialStock, $request, $stock, $logger) {
            $product = Product::create($data + ['stock' => 0]);

            if ($initialStock > 0) {
                $stock->adjust(
                    $product,
                    $initialStock,
                    'Stok awal',
                    $request->user(),
                    StockMovementType::In
                );
            }

            $logger->log('product.created', $product, 'Produk dibuat');

            return $product;
        });

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Produk {$product->name} berhasil dibuat.");
    }

    public function edit(Product $product, SettingService $settings): View
    {
        $product->load([
            'stockMovements' => fn ($query) => $query->latest('created_at')->latest('id')->limit(25),
        ]);

        return view('admin.products.edit', [
            'product' => $product,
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

        $logger->log('stock.adjusted', $product, 'Stok produk disesuaikan', [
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
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');

        $product->update($data);

        $logger->log('product.updated', $product, 'Produk diubah');

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product, ActivityLogger $logger): RedirectResponse
    {
        $product->delete();

        $logger->log('product.deleted', $product, 'Produk dihapus');

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produk berhasil dihapus.');
    }
}
