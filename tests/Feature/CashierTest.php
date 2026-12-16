<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CashierTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_cashier(): void
    {
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->post(route('admin.cashiers.store'), [
            'name' => 'Kasir Satu',
            'username' => 'kasir_satu',
            'email' => 'kasir1@example.com',
            'password' => 'cashier-password-123',
            'password_confirmation' => 'cashier-password-123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.cashiers.index'));

        $cashier = User::query()->where('username', 'kasir_satu')->firstOrFail();

        $this->assertSame(Role::Cashier, $cashier->role);
        $this->assertTrue($cashier->is_active);
        $this->assertFalse($cashier->must_change_password);
        $this->assertTrue(Hash::check('cashier-password-123', $cashier->password));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'cashier.created',
            'subject_id' => $cashier->id,
        ]);
    }

    public function test_newly_created_cashier_can_login_without_changing_password(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.cashiers.store'), [
            'name' => 'Kasir Langsung',
            'username' => 'kasir_langsung',
            'email' => 'kasir-langsung@example.com',
            'password' => 'cashier-password-123',
            'password_confirmation' => 'cashier-password-123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.cashiers.index'));

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'username' => 'kasir_langsung',
            'password' => 'cashier-password-123',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticated();
    }

    public function test_owner_can_update_cashier_and_deactivate(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create([
            'name' => 'Nama Lama',
        ]);

        $this->actingAs($owner)->put(route('admin.cashiers.update', $cashier), [
            'name' => 'Nama Baru',
            'username' => $cashier->username,
            'email' => $cashier->email,
            'is_active' => '0',
        ])->assertRedirect(route('admin.cashiers.index'));

        $cashier->refresh();
        $this->assertSame('Nama Baru', $cashier->name);
        $this->assertFalse($cashier->is_active);

        $this->actingAs($owner)
            ->delete(route('admin.cashiers.destroy', $cashier))
            ->assertRedirect(route('admin.cashiers.index'));

        $this->assertFalse($cashier->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'cashier.deactivated']);
    }

    public function test_owner_can_change_cashier_password_in_one_action(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create([
            'password' => 'old-cashier-password',
        ]);

        $this->actingAs($owner)->put(route('admin.cashiers.update', $cashier), [
            'name' => $cashier->name,
            'username' => $cashier->username,
            'email' => $cashier->email,
            'password' => 'reset-cashier-password',
            'password_confirmation' => 'reset-cashier-password',
            'is_active' => '1',
        ])->assertRedirect(route('admin.cashiers.index'));

        $cashier->refresh();
        $this->assertTrue(Hash::check('reset-cashier-password', $cashier->password));
        $this->assertFalse($cashier->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'cashier.password_reset']);
    }

    public function test_owner_cannot_manage_owner_account_through_cashier_routes(): void
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create([
            'username' => 'owner_dua',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.cashiers.edit', $otherOwner))
            ->assertNotFound();

        $this->actingAs($owner)
            ->put(route('admin.cashiers.update', $otherOwner), [
                'name' => 'Tidak Boleh',
                'username' => $otherOwner->username,
            ])
            ->assertNotFound();
    }

    public function test_cashier_username_must_be_unique(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($owner)
            ->from(route('admin.cashiers.create'))
            ->post(route('admin.cashiers.store'), [
                'name' => 'Kasir Duplikat',
                'username' => $cashier->username,
                'password' => 'cashier-password-123',
                'password_confirmation' => 'cashier-password-123',
            ])
            ->assertRedirect(route('admin.cashiers.create'))
            ->assertSessionHasErrors('username');
    }
}
