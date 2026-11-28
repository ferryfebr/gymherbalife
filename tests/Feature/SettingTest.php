<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_settings_and_change_is_logged(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->put(route('admin.settings.update'), $this->payload([
            'store_name' => 'Toko Baru',
            'gym_bonus_min_total' => '70000',
            'spend_includes_menu' => '1',
        ]));

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('settings', ['key' => 'store_name', 'value' => 'Toko Baru']);
        $this->assertDatabaseHas('settings', ['key' => 'gym_bonus_min_total', 'value' => '70000']);
        $this->assertDatabaseHas('settings', ['key' => 'spend_includes_menu', 'value' => '1']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated']);

        $settings = app(SettingService::class);
        $this->assertSame('Toko Baru', $settings->get('store_name'));
        $this->assertTrue($settings->boolean('spend_includes_menu'));
    }

    public function test_unchecked_booleans_are_saved_as_zero(): void
    {
        $owner = User::factory()->owner()->create();

        $payload = $this->payload();
        unset(
            $payload['gym_bonus_requires_product'],
            $payload['spend_includes_menu'],
            $payload['allow_negative_stock'],
            $payload['ktp_required']
        );

        $this->actingAs($owner)
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'));

        foreach ([
            'gym_bonus_requires_product',
            'spend_includes_menu',
            'allow_negative_stock',
            'ktp_required',
        ] as $key) {
            $this->assertDatabaseHas('settings', ['key' => $key, 'value' => '0']);
        }
    }

    public function test_receipt_width_must_be_32_or_48(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $this->payload(['receipt_width' => '99']))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('receipt_width');
    }

    public function test_cashier_cannot_update_settings(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->put(route('admin.settings.update'), $this->payload())
            ->assertForbidden();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'store_name' => 'Herbalife Test',
            'store_address' => 'Jalan Contoh 1',
            'store_phone' => '081200000000',
            'receipt_footer' => 'Terima kasih',
            'receipt_width' => '32',
            'gym_bonus_min_total' => '65000',
            'gym_close_time' => '21:00',
            'gym_bonus_requires_product' => '0',
            'spend_includes_menu' => '0',
            'allow_negative_stock' => '0',
            'ktp_required' => '0',
        ], $overrides);
    }
}
