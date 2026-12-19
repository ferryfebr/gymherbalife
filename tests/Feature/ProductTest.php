<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_owner_can_create_product_with_initial_stock_movement(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->post(route('admin.products.store'), [
            'name' => 'Produk Protein',
            'description' => 'Protein bubuk untuk minuman.',
            'cost' => '250000',
            'price' => '350000',
            'points' => '12.5',
            'stock' => '10',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', 'PRODUK PROTEIN')->firstOrFail();

        $this->assertSame(350000, $product->price);
        $this->assertSame(250000, $product->cost);
        $this->assertSame('12.50', $product->points);
        $this->assertSame(10, $product->stock);
        $this->assertTrue($product->is_active);
        $this->assertSame(28.6, $product->profitMargin());

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'qty' => 10,
            'stock_after' => 10,
            'note' => 'Stok awal',
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.created']);
    }

    public function test_product_update_does_not_change_stock_directly(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'name' => 'Nama Baru',
            'description' => 'Deskripsi baru',
            'cost' => '100000',
            'price' => '123000',
            'points' => '8.75',
            'stock' => '999',
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('NAMA BARU', $product->name);
        $this->assertSame(123000, $product->price);
        $this->assertSame(100000, $product->cost);
        $this->assertSame('8.75', $product->points);
        $this->assertSame(5, $product->stock);
    }

    public function test_product_can_be_soft_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create();

        $this->actingAs($owner)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.deleted']);
    }

    public function test_owner_can_open_product_edit_page(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create(['name' => 'Produk Edit']);

        $this->actingAs($owner)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Produk Edit')
            ->assertSee('Laba bersih')
            ->assertDontSee('Laba kotor');
    }

    public function test_low_stock_product_is_marked_on_index(): void
    {
        $owner = User::factory()->owner()->create();
        Product::factory()->create([
            'name' => 'Produk Hampir Habis',
            'stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Produk Hampir Habis')
            ->assertSee('Stok menipis');
    }
}
