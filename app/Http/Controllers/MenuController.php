<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\MenuRequest;
use App\Http\Requests\MenuStockRequest;
use App\Models\Menu;
use App\Services\ActivityLogger;
use App\Services\MenuStockService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request, SettingService $settings): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'low_stock' => ['nullable', 'boolean'],
        ]);

        $threshold = $settings->integer('low_stock_threshold');

        $menus = Menu::query()
            ->when($filters['q'] ?? null, fn ($query, $value) => $query->search($value))
            ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock($threshold))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.menus.index', [
            'menus' => $menus,
            'filters' => $filters,
            'lowStockCount' => Menu::query()->lowStock($threshold)->count(),
            'lowStockThreshold' => $threshold,
        ]);
    }

    public function create(): View
    {
        return view('admin.menus.create', [
            'menu' => new Menu,
        ]);
    }

    public function store(
        MenuRequest $request,
        MenuStockService $stock,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $initialStock = (int) $data['stock'];
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');

        $menu = DB::transaction(function () use ($data, $initialStock, $request, $stock, $logger) {
            $menu = Menu::create($data + ['stock' => 0]);

            if ($initialStock > 0) {
                $stock->adjust(
                    $menu,
                    $initialStock,
                    'Stok awal',
                    $request->user(),
                    StockMovementType::In
                );
            }

            $logger->log('menu.created', $menu, "Menu {$menu->name} dibuat", [
                'name' => $menu->name,
                'price' => $menu->price,
                'cost' => $menu->cost,
                'stock' => $initialStock,
            ]);

            return $menu;
        });

        return redirect()
            ->route('admin.menus.index')
            ->with('status', "Menu {$menu->name} berhasil dibuat.");
    }

    public function edit(Menu $menu, SettingService $settings): View
    {
        $menu->load([
            'menuStockMovements' => fn ($query) => $query->limit(25),
        ]);

        return view('admin.menus.edit', [
            'menu' => $menu,
            'lowStockThreshold' => $settings->integer('low_stock_threshold'),
        ]);
    }

    public function adjustStock(
        MenuStockRequest $request,
        Menu $menu,
        MenuStockService $stock,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $qty = (int) $data['qty'] * ($data['direction'] === 'out' ? -1 : 1);

        $movement = $stock->adjust(
            $menu,
            $qty,
            $data['note'],
            $request->user(),
            $data['direction'] === 'out' ? StockMovementType::Adjustment : StockMovementType::In
        );

        $logger->log('menu.stock_adjusted', $menu, "Stok menu {$menu->name} disesuaikan", [
            'qty' => $movement->qty,
            'stock_after' => $movement->stock_after,
            'note' => $data['note'],
        ]);

        return redirect()
            ->route('admin.menus.edit', $menu)
            ->with('status', "Stok {$menu->name} berhasil disesuaikan.");
    }

    public function update(
        MenuRequest $request,
        Menu $menu,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');

        $before = $menu->only(['name', 'description', 'price', 'cost', 'is_active']);
        $menu->update($data);
        $after = $menu->fresh()->only(['name', 'description', 'price', 'cost', 'is_active']);
        $changes = [];

        foreach ($after as $field => $value) {
            if ((string) ($before[$field] ?? '') !== (string) ($value ?? '')) {
                $changes[$field] = ['old' => $before[$field] ?? null, 'new' => $value];
            }
        }

        $logger->log('menu.updated', $menu, "Menu {$menu->name} diubah", [
            'name' => $menu->name,
            'changes' => $changes,
        ]);

        return redirect()
            ->route('admin.menus.index')
            ->with('status', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu, ActivityLogger $logger): RedirectResponse
    {
        $name = $menu->name;
        $menu->delete();

        $logger->log('menu.deleted', $menu, "Menu {$name} dihapus", ['name' => $name]);

        return redirect()
            ->route('admin.menus.index')
            ->with('status', 'Menu berhasil dihapus.');
    }
}
