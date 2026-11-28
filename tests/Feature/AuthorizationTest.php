<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_protected_pages(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('pos.index'))->assertRedirect(route('login'));
        $this->get(route('admin.settings.edit'))->assertRedirect(route('login'));
    }

    public function test_cashier_cannot_access_owner_pages(): void
    {
        $cashier = User::factory()->cashier()->create();

        $urls = [
            route('admin.dashboard'),
            route('admin.settings.edit'),
            route('admin.logs.index'),
            route('admin.cashiers.index'),
            route('admin.cashiers.create'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($cashier)->get($url)->assertForbidden();
        }
    }

    public function test_owner_can_access_owner_pages(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('admin.settings.edit'))->assertOk();
        $this->actingAs($owner)->get(route('admin.logs.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.cashiers.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.cashiers.create'))->assertOk();
    }

    public function test_inactive_user_with_active_session_is_logged_out(): void
    {
        $cashier = User::factory()->cashier()->inactive()->create();

        $this->actingAs($cashier)
            ->get(route('home'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_security_headers_are_present(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin');
    }
}
