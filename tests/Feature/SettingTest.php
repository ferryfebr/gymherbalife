<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_discount_settings_and_change_is_logged(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->put(route('admin.settings.update'), $this->payload([
            'gym_bonus_min_total' => '70000',
            'spend_includes_menu' => '1',
        ]));

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('settings', ['key' => 'gym_bonus_min_total', 'value' => '70000']);
        $this->assertDatabaseHas('settings', ['key' => 'spend_includes_menu', 'value' => '1']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated']);

        $settings = app(SettingService::class);
        $this->assertSame('70000', $settings->get('gym_bonus_min_total'));
        $this->assertTrue($settings->boolean('spend_includes_menu'));
    }

    public function test_identity_and_receipt_settings_are_not_changed_from_settings_form(): void
    {
        $owner = User::factory()->owner()->create();
        $settings = app(SettingService::class);
        $settings->set('store_name', 'Nama Tetap', $owner->id);
        $settings->set('store_address', 'Alamat Tetap', $owner->id);
        $settings->set('store_phone', '081200000000', $owner->id);
        $settings->set('receipt_footer', 'Footer Tetap', $owner->id);
        $settings->set('receipt_width', '48', $owner->id);

        $this->actingAs($owner)
            ->put(route('admin.settings.update'), $this->payload([
                'store_name' => 'Diubah',
                'store_address' => 'Diubah',
                'store_phone' => '000',
                'receipt_footer' => 'Diubah',
                'receipt_width' => '32',
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('Nama Tetap', $settings->get('store_name'));
        $this->assertSame('Alamat Tetap', $settings->get('store_address'));
        $this->assertSame('081200000000', $settings->get('store_phone'));
        $this->assertSame('Footer Tetap', $settings->get('receipt_footer'));
        $this->assertSame('48', $settings->get('receipt_width'));

        $this->actingAs($owner)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Diskon')
            ->assertDontSee('Identitas dan Struk');
    }

    public function test_unchecked_booleans_are_saved_as_zero(): void
    {
        $owner = User::factory()->owner()->create();

        $payload = $this->payload();
        unset(
            $payload['gym_bonus_requires_product'],
            $payload['spend_includes_menu'],
            $payload['ktp_required']
        );

        $this->actingAs($owner)
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'));

        foreach ([
            'gym_bonus_requires_product',
            'spend_includes_menu',
            'ktp_required',
        ] as $key) {
            $this->assertDatabaseHas('settings', ['key' => $key, 'value' => '0']);
        }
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
            'gym_bonus_min_total' => '65000',
            'gym_close_time' => '21:00',
            'gym_bonus_requires_product' => '0',
            'spend_includes_menu' => '0',
            'low_stock_threshold' => '5',
            'ktp_required' => '0',
        ], $overrides);
    }
}
