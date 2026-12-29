<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_product_update_log_names_the_product_and_describes_changes(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create([
            'name' => 'F1 SHAKE',
            'description' => null,
            'price' => 100000,
            'cost' => 40000,
            'points' => 10,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'name' => 'F1 SHAKE',
            'description' => 'Keterangan berubah',
            'cost' => '45000',
            'price' => '150000',
            'points' => '12.5',
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'product.updated',
            'description' => 'Produk F1 SHAKE diubah',
        ]);

        $this->actingAs($owner)->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Produk F1 SHAKE diubah')
            ->assertSee('Harga Jual: Rp 100.000 â†’ Rp 150.000')
            ->assertSee('HPP / Modal: Rp 40.000 â†’ Rp 45.000')
            ->assertSee('Keterangan: - â†’ Keterangan berubah');
    }

    public function test_settings_update_log_explains_which_setting_changed(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->put(route('admin.settings.update'), [
            'gym_bonus_min_total' => '70000',
            'gym_close_time' => '22:00',
            'gym_bonus_requires_product' => '0',
            'gym_monthly_product_keywords' => 'SHAKE, ALOE',
            'spend_includes_menu' => '0',
            'low_stock_threshold' => '5',
            'ktp_required' => '0',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->actingAs($owner)->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Jam Tutup Gym: 21:00 â†’ 22:00')
            ->assertSee('Produk Free Gym 1 Bulan: SHAKE, ALOE, TEA, PPP â†’ SHAKE, ALOE');

        $this->assertSame('SHAKE, ALOE', app(SettingService::class)->get('gym_monthly_product_keywords'));
    }
}
