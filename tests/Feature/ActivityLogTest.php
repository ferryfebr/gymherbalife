<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_filter_activity_logs(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();

        ActivityLog::create([
            'user_id' => $cashier->id,
            'action' => 'cashier.created',
            'description' => 'Akun kasir dibuat',
            'created_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => 'settings.updated',
            'description' => 'Pengaturan diperbarui',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('admin.logs.index', [
            'user_id' => $cashier->id,
            'action' => 'cashier.created',
        ]));

        $response->assertOk();
        $response->assertSee('Akun kasir dibuat');
        $response->assertDontSee('Pengaturan diperbarui');
    }

    public function test_activity_log_has_no_edit_or_delete_route(): void
    {
        $owner = User::factory()->owner()->create();
        $log = ActivityLog::create([
            'user_id' => $owner->id,
            'action' => 'auth.login',
            'description' => 'Login berhasil',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->put('/admin/logs/'.$log->id)
            ->assertNotFound();

        $this->actingAs($owner)
            ->delete('/admin/logs/'.$log->id)
            ->assertNotFound();
    }
}
