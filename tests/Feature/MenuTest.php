<?php

namespace Tests\Feature;

use App\Enums\MenuOptionKind;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_menu_with_variants_and_addons(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->post(route('admin.menus.store'), [
            'name' => 'Paket Shake',
            'description' => 'Menu contoh',
            'is_active' => '1',
            'variants' => [
                ['id' => '', 'name' => 'Shake saja', 'price' => '28000', 'is_active' => '1'],
                ['id' => '', 'name' => 'Teh saja', 'price' => '15000', 'is_active' => '0'],
            ],
            'addons' => [
                ['id' => '', 'name' => 'Extra Protein', 'price' => '8000', 'is_active' => '1'],
            ],
        ]);

        $response->assertRedirect(route('admin.menus.index'));

        $menu = Menu::query()->where('name', 'Paket Shake')->firstOrFail();

        $this->assertTrue($menu->is_active);
        $this->assertSame(2, $menu->variants()->count());
        $this->assertSame(1, $menu->addons()->count());
        $this->assertDatabaseHas('menu_options', [
            'menu_id' => $menu->id,
            'kind' => MenuOptionKind::Variant->value,
            'name' => 'Shake saja',
            'price' => 28000,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'menu.created']);
    }

    public function test_active_menu_requires_at_least_one_active_variant(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->from(route('admin.menus.create'))
            ->post(route('admin.menus.store'), [
                'name' => 'Menu Tanpa Varian Aktif',
                'is_active' => '1',
                'variants' => [
                    ['id' => '', 'name' => 'Varian Nonaktif', 'price' => '10000', 'is_active' => '0'],
                ],
            ])
            ->assertRedirect(route('admin.menus.create'))
            ->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('menus', 0);
    }

    public function test_inactive_menu_may_have_only_inactive_variants(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.menus.store'), [
            'name' => 'Menu Nonaktif',
            'is_active' => '0',
            'variants' => [
                ['id' => '', 'name' => 'Varian Nonaktif', 'price' => '10000', 'is_active' => '0'],
            ],
        ])->assertRedirect(route('admin.menus.index'));

        $menu = Menu::query()->where('name', 'Menu Nonaktif')->firstOrFail();
        $this->assertFalse($menu->is_active);
    }

    public function test_menu_requires_at_least_one_variant(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->from(route('admin.menus.create'))
            ->post(route('admin.menus.store'), [
                'name' => 'Menu Kosong',
                'is_active' => '0',
                'variants' => [],
            ])
            ->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('menus', 0);
    }

    public function test_menu_update_keeps_existing_ids_and_deactivates_removed_addons(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create();
        $variant = MenuOption::factory()->create([
            'menu_id' => $menu->id,
            'kind' => MenuOptionKind::Variant,
            'name' => 'Varian Lama',
            'price' => 10000,
            'is_active' => true,
        ]);
        $addon = MenuOption::factory()->addon()->create([
            'menu_id' => $menu->id,
            'name' => 'Addon Lama',
            'price' => 3000,
            'is_active' => true,
        ]);

        $this->actingAs($owner)->put(route('admin.menus.update', $menu), [
            'name' => 'Menu Baru',
            'is_active' => '1',
            'variants' => [
                ['id' => (string) $variant->id, 'name' => 'Varian Baru', 'price' => '12000', 'is_active' => '1'],
            ],
            'addons' => [],
        ])->assertRedirect(route('admin.menus.index'));

        $variant->refresh();
        $addon->refresh();

        $this->assertSame('Varian Baru', $variant->name);
        $this->assertSame(12000, $variant->price);
        $this->assertTrue($variant->is_active);
        $this->assertFalse($addon->is_active);
        $this->assertSame('Menu Baru', $menu->fresh()->name);
    }

    public function test_owner_can_open_menu_edit_page(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create(['name' => 'Menu Edit']);
        MenuOption::factory()->create(['menu_id' => $menu->id]);

        $this->actingAs($owner)
            ->get(route('admin.menus.edit', $menu))
            ->assertOk()
            ->assertSee('Menu Edit');
    }

    public function test_menu_can_be_soft_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create();

        $this->actingAs($owner)
            ->delete(route('admin.menus.destroy', $menu))
            ->assertRedirect(route('admin.menus.index'));

        $this->assertSoftDeleted('menus', ['id' => $menu->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'menu.deleted']);
    }
}
