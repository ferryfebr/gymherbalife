<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_must_change_password_cannot_access_admin_pages(): void
    {
        $owner = User::factory()->owner()->mustChangePassword()->create();

        $this->actingAs($owner)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('password.change'));
    }

    public function test_owner_can_change_password_with_minimum_eight_characters(): void
    {
        $owner = User::factory()->owner()->mustChangePassword()->create([
            'password' => 'old-owner-password-1',
        ]);

        $response = $this->actingAs($owner)->put(route('password.update'), [
            'current_password' => 'old-owner-password-1',
            'password' => 'newpass8',
            'password_confirmation' => 'newpass8',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertTrue(Hash::check('newpass8', $owner->fresh()->password));
        $this->assertFalse($owner->fresh()->must_change_password);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.password_changed',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_cashier_can_change_password_with_minimum_eight_characters(): void
    {
        $cashier = User::factory()->cashier()->mustChangePassword()->create([
            'password' => 'old-cashier-password',
        ]);

        $response = $this->actingAs($cashier)->put(route('password.update'), [
            'current_password' => 'old-cashier-password',
            'password' => 'cashpass8',
            'password_confirmation' => 'cashpass8',
        ]);

        $response->assertRedirect(route('pos.index'));
        $this->assertTrue(Hash::check('cashpass8', $cashier->fresh()->password));
        $this->assertFalse($cashier->fresh()->must_change_password);
    }

    public function test_password_shorter_than_eight_characters_is_rejected(): void
    {
        $owner = User::factory()->owner()->mustChangePassword()->create([
            'password' => 'old-owner-password-1',
        ]);

        $this->actingAs($owner)->put(route('password.update'), [
            'current_password' => 'old-owner-password-1',
            'password' => 'short7x',
            'password_confirmation' => 'short7x',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-owner-password-1', $owner->fresh()->password));
        $this->assertTrue($owner->fresh()->must_change_password);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => 'old-owner-password-1',
        ]);

        $this->actingAs($owner)->put(route('password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-owner-password-2',
            'password_confirmation' => 'new-owner-password-2',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-owner-password-1', $owner->fresh()->password));
    }
}
