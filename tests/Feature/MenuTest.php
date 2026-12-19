<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_menu_with_price_cost_and_initial_stock(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->post(route('admin.menus.store'), [
            'name' => 'Paket Sarapan',
            'description' => 'Shake, teh & aloe',
            'price' => '70000',
            'cost' => '36150',
            'stock' => '20',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.menus.index'));

        $menu = Menu::query()->where('name', 'Paket Sarapan')->firstOrFail();

        $this->assertTrue($menu->is_active);
        $this->assertSame(70000, $menu->price);
        $this->assertSame(36150, $menu->cost);
        $this->assertSame(20, $menu->stock);
        $this->assertSame(33850, $menu->price - $menu->cost);

        $this->assertDatabaseHas('menu_stock_movements', [
            'menu_id' => $menu->id,
            'type' => 'in',
            'qty' => 20,
            'stock_after' => 20,
            'note' => 'Stok awal',
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'menu.created']);
    }

    public function test_menu_requires_name_price_cost_and_stock_on_create(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->from(route('admin.menus.create'))
            ->post(route('admin.menus.store'), [
                'name' => 'Menu Kosong',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors(['price', 'cost', 'stock']);

        $this->assertDatabaseCount('menus', 0);
    }

    public function test_menu_update_does_not_change_stock_directly(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create([
            'name' => 'Menu Lama',
            'price' => 30000,
            'cost' => 15000,
            'stock' => 7,
        ]);

        $this->actingAs($owner)->put(route('admin.menus.update', $menu), [
            'name' => 'Menu Baru',
            'description' => 'Deskripsi baru',
            'price' => '35000',
            'cost' => '18000',
            'stock' => '999',
            'is_active' => '1',
        ])->assertRedirect(route('admin.menus.index'));

        $menu->refresh();
        $this->assertSame('Menu Baru', $menu->name);
        $this->assertSame(35000, $menu->price);
        $this->assertSame(18000, $menu->cost);
        $this->assertSame(7, $menu->stock);
    }

    public function test_owner_can_adjust_menu_stock(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create(['stock' => 10]);

        $this->actingAs($owner)->post(route('admin.menus.stock', $menu), [
            'direction' => 'in',
            'qty' => '5',
            'note' => 'Stok masuk supplier',
        ])->assertRedirect(route('admin.menus.edit', $menu));

        $this->assertSame(15, $menu->fresh()->stock);
        $this->assertDatabaseHas('menu_stock_movements', [
            'menu_id' => $menu->id,
            'type' => 'in',
            'qty' => 5,
            'stock_after' => 15,
            'note' => 'Stok masuk supplier',
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'menu.stock_adjusted']);
    }

    public function test_adjusting_menu_stock_below_zero_is_rejected(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create(['stock' => 5]);

        $this->actingAs($owner)
            ->from(route('admin.menus.edit', $menu))
            ->post(route('admin.menus.stock', $menu), [
                'direction' => 'out',
                'qty' => '10',
                'note' => 'Koreksi salah input',
            ])
            ->assertRedirect(route('admin.menus.edit', $menu))
            ->assertSessionHasErrors('qty');

        $this->assertSame(5, $menu->fresh()->stock);
        $this->assertDatabaseCount('menu_stock_movements', 0);
    }

    public function test_owner_can_open_menu_edit_page(): void
    {
        $owner = User::factory()->owner()->create();
        $menu = Menu::factory()->create(['name' => 'Menu Edit']);

        $this->actingAs($owner)
            ->get(route('admin.menus.edit', $menu))
            ->assertOk()
            ->assertSee('Menu Edit')
            ->assertSee('Riwayat Stok');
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
