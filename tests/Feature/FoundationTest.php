<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_root_to_login(): void
    {
        $this->get(route('home'))
            ->assertRedirect(route('login'));
    }

    public function test_owner_is_redirected_from_root_to_dashboard(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('home'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_cashier_is_redirected_from_root_to_pos(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->get(route('home'))
            ->assertRedirect(route('pos.index'));
    }

    public function test_application_uses_required_locale_and_timezone(): void
    {
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('Asia/Makassar', config('app.timezone'));
    }

    public function test_application_uses_mysql_connection(): void
    {
        $this->assertSame('mysql', config('database.default'));
    }
}
