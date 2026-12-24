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
            route('admin.products.index'),
            route('admin.products.prices'),
            route('admin.products.create'),
            route('admin.menus.index'),
            route('admin.menus.create'),
            route('admin.members.index'),
            route('admin.members.create'),
            route('admin.tiers.index'),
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
        $this->actingAs($owner)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.products.prices'))->assertOk();
        $this->actingAs($owner)->get(route('admin.products.create'))->assertOk();
        $this->actingAs($owner)->get(route('admin.menus.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.menus.create'))->assertOk();
        $this->actingAs($owner)->get(route('admin.stock.index'))->assertRedirect(route('admin.products.index'));
        $this->actingAs($owner)->get(route('admin.members.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.members.create'))->assertOk();
        $this->actingAs($owner)->get(route('admin.tiers.index'))->assertOk();
        $this->actingAs($owner)->get(route('admin.reports.index'))->assertRedirect(route('admin.reports.daily'));
        $this->actingAs($owner)->get(route('admin.finance.index'))->assertOk();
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
