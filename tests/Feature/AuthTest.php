<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_owner_can_login_and_is_redirected_to_dashboard(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => 'owner-password-123',
        ]);

        $response = $this->post(route('login.store'), [
            'username' => $owner->username,
            'password' => 'owner-password-123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.login',
            'user_id' => $owner->id,
        ]);
    }

    public function test_cashier_can_login_and_is_redirected_to_pos(): void
    {
        $cashier = User::factory()->cashier()->create([
            'password' => 'cashier-password-123',
        ]);

        $this->post(route('login.store'), [
            'username' => $cashier->username,
            'password' => 'cashier-password-123',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($cashier);
    }

    public function test_authenticated_owner_opening_login_is_redirected_to_dashboard(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_authenticated_cashier_opening_login_is_redirected_to_pos(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->get(route('login'))
            ->assertRedirect(route('pos.index'));
    }

    public function test_wrong_password_is_rejected_and_logged(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => 'owner-password-123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => $owner->username,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.login_failed',
            'user_id' => null,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $cashier = User::factory()->cashier()->inactive()->create([
            'password' => 'cashier-password-123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => $cashier->username,
            'password' => 'cashier-password-123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_login_is_limited_after_five_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), [
                'username' => 'missing-user',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post(route('login.store'), [
            'username' => 'missing-user',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_logout_invalidates_session_and_writes_log(): void
    {
        $cashier = User::factory()->cashier()->create();

        $response = $this->actingAs($cashier)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.logout',
            'user_id' => $cashier->id,
        ]);
    }

    public function test_user_who_must_change_password_is_sent_to_change_page(): void
    {
        $cashier = User::factory()->cashier()->mustChangePassword()->create([
            'password' => 'cashier-password-123',
        ]);

        $this->post(route('login.store'), [
            'username' => $cashier->username,
            'password' => 'cashier-password-123',
        ])->assertRedirect(route('password.change'));

        $this->assertAuthenticatedAs($cashier);
    }
}
