<?php

namespace App\Http\Controllers;

use App\Enums\MenuOptionKind;
use App\Http\Requests\MenuRequest;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $menus = Menu::query()
            ->withCount([
                'options as variants_count' => fn ($query) => $query
                    ->where('kind', MenuOptionKind::Variant->value),
                'options as addons_count' => fn ($query) => $query
                    ->where('kind', MenuOptionKind::Addon->value),
                'options as active_variants_count' => fn ($query) => $query
                    ->where('kind', MenuOptionKind::Variant->value)
                    ->where('is_active', true),
            ])
            ->when($filters['q'] ?? null, fn ($query, $value) => $query->search($value))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.menus.index', [
            'menus' => $menus,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.menus.create', [
            'menu' => new Menu,
            'initialVariants' => [
                ['id' => null, 'name' => '', 'price' => 0, 'cost' => 0, 'is_active' => true],
            ],
            'initialAddons' => [],
        ]);
    }

    public function store(MenuRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $menu = $this->persist(new Menu, $data, $request);

        $logger->log('menu.created', $menu, 'Menu dibuat');

        return redirect()
            ->route('admin.menus.index')
            ->with('status', "Menu {$menu->name} berhasil dibuat.");
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.edit', [
            'menu' => $menu,
            'initialVariants' => $this->optionRows($menu, MenuOptionKind::Variant),
            'initialAddons' => $this->optionRows($menu, MenuOptionKind::Addon),
        ]);
    }

    public function update(
        MenuRequest $request,
        Menu $menu,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $this->persist($menu, $data, $request);

        $logger->log('menu.updated', $menu, 'Menu diubah');

        return redirect()
            ->route('admin.menus.index')
            ->with('status', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu, ActivityLogger $logger): RedirectResponse
    {
        $menu->delete();

        $logger->log('menu.deleted', $menu, 'Menu dihapus');

        return redirect()
            ->route('admin.menus.index')
            ->with('status', 'Menu berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(Menu $menu, array $data, Request $request): Menu
    {
        return DB::transaction(function () use ($menu, $data, $request) {
            $menu->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ])->save();

            $this->syncOptions($menu, $data['variants'], MenuOptionKind::Variant);
            $this->syncOptions($menu, $data['addons'] ?? [], MenuOptionKind::Addon);

            return $menu;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $options
     */
    private function syncOptions(Menu $menu, array $options, MenuOptionKind $kind): void
    {
        $keptIds = [];

        foreach ($options as $index => $option) {
            $payload = [
                'name' => $option['name'],
                'price' => (int) $option['price'],
                'cost' => (int) ($option['cost'] ?? 0),
                'is_active' => filter_var($option['is_active'] ?? false, FILTER_VALIDATE_BOOL),
                'sort_order' => $index,
            ];

            $id = ! empty($option['id']) ? (int) $option['id'] : null;
            $existing = $id === null
                ? null
                : $menu->options()->whereKey($id)->where('kind', $kind->value)->first();

            if ($existing !== null) {
                $existing->update($payload);
                $keptIds[] = $existing->id;
            } else {
                $created = $menu->options()->create($payload + ['kind' => $kind]);
                $keptIds[] = $created->id;
            }
        }

        $stale = $menu->options()->where('kind', $kind->value);

        if ($keptIds === []) {
            $stale->update(['is_active' => false]);
        } else {
            $stale->whereNotIn('id', $keptIds)->update(['is_active' => false]);
        }
    }

    /**
     * @return array<int, array{id: int, name: string, price: int, is_active: bool}>
     */
    private function optionRows(Menu $menu, MenuOptionKind $kind): array
    {
        return $menu->options()
            ->where('kind', $kind->value)
            ->get()
            ->map(fn (MenuOption $option) => [
                'id' => $option->id,
                'name' => $option->name,
                'price' => $option->price,
                'cost' => $option->cost,
                'is_active' => $option->is_active,
            ])
            ->all();
    }
}
