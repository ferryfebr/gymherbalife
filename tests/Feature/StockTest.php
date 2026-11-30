<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    public function test_adjustment_records_movement_and_activity_log(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->actingAs($owner)->post(route('admin.products.stock', $product), [
            'direction' => 'in',
            'qty' => '5',
            'note' => 'Stok masuk supplier',
        ]);

        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame(15, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'qty' => 5,
            'stock_after' => 15,
            'note' => 'Stok masuk supplier',
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'stock.adjusted']);
    }

    public function test_reducing_stock_below_zero_is_always_rejected(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($owner)
            ->from(route('admin.products.edit', $product))
            ->post(route('admin.products.stock', $product), [
                'direction' => 'out',
                'qty' => '10',
                'note' => 'Koreksi salah input',
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors('qty');

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_adjustment_requires_note(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create();

        $this->actingAs($owner)
            ->from(route('admin.products.edit', $product))
            ->post(route('admin.products.stock', $product), [
                'direction' => 'in',
                'qty' => '5',
            ])
            ->assertSessionHasErrors('note');
    }
}
