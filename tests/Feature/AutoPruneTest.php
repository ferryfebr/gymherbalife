<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AutoPruneTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_prune_cleans_expired_technical_data_and_keeps_fresh_data(): void
    {
        $now = now();

        DB::table('cache')->insert([
            ['key' => 'old-cache', 'value' => 'x', 'expiration' => $now->copy()->subMinute()->timestamp],
            ['key' => 'fresh-cache', 'value' => 'x', 'expiration' => $now->copy()->addHour()->timestamp],
        ]);
        DB::table('cache_locks')->insert([
            ['key' => 'old-lock', 'owner' => 'a', 'expiration' => $now->copy()->subMinute()->timestamp],
            ['key' => 'fresh-lock', 'owner' => 'b', 'expiration' => $now->copy()->addHour()->timestamp],
        ]);
        DB::table('sessions')->insert([
            [
                'id' => 'old-session',
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => 'x',
                'last_activity' => $now->copy()->subMinutes((int) config('session.lifetime', 120) + 5)->timestamp,
            ],
            [
                'id' => 'fresh-session',
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => 'x',
                'last_activity' => $now->timestamp,
            ],
        ]);
        DB::table('password_reset_tokens')->insert([
            ['email' => 'old@example.test', 'token' => 'x', 'created_at' => $now->copy()->subHours(30)],
            ['email' => 'fresh@example.test', 'token' => 'x', 'created_at' => $now->copy()->subHour()],
        ]);
        DB::table('jobs')->insert([
            [
                'queue' => 'default',
                'payload' => 'x',
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => $now->copy()->subDays(40)->timestamp,
                'created_at' => $now->copy()->subDays(40)->timestamp,
            ],
            [
                'queue' => 'default',
                'payload' => 'x',
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => $now->copy()->subDay()->timestamp,
                'created_at' => $now->copy()->subDay()->timestamp,
            ],
        ]);
        DB::table('failed_jobs')->insert([
            [
                'uuid' => 'old-failed',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => 'x',
                'exception' => 'x',
                'failed_at' => $now->copy()->subDays(40),
            ],
            [
                'uuid' => 'fresh-failed',
                'connection' => 'database',
                'queue' => 'default',
                'payload' => 'x',
                'exception' => 'x',
                'failed_at' => $now->copy()->subDay(),
            ],
        ]);
        DB::table('job_batches')->insert([
            [
                'id' => 'old-batch',
                'name' => 'Old',
                'total_jobs' => 1,
                'pending_jobs' => 0,
                'failed_jobs' => 0,
                'failed_job_ids' => '[]',
                'options' => null,
                'cancelled_at' => null,
                'created_at' => $now->copy()->subDays(40)->timestamp,
                'finished_at' => $now->copy()->subDays(40)->timestamp,
            ],
            [
                'id' => 'fresh-batch',
                'name' => 'Fresh',
                'total_jobs' => 1,
                'pending_jobs' => 0,
                'failed_jobs' => 0,
                'failed_job_ids' => '[]',
                'options' => null,
                'cancelled_at' => null,
                'created_at' => $now->copy()->subDay()->timestamp,
                'finished_at' => $now->copy()->subDay()->timestamp,
            ],
        ]);
        DB::table('activity_logs')->insert([
            ['user_id' => null, 'action' => 'old.action', 'description' => 'Old', 'created_at' => $now->copy()->subDays(500)],
            ['user_id' => null, 'action' => 'fresh.action', 'description' => 'Fresh', 'created_at' => $now->copy()->subDays(10)],
        ]);

        $this->artisan('system:prune')
            ->expectsOutputToContain('Pembersihan data sistem selesai:')
            ->assertSuccessful();

        $this->assertDatabaseMissing('cache', ['key' => 'old-cache']);
        $this->assertDatabaseHas('cache', ['key' => 'fresh-cache']);
        $this->assertDatabaseMissing('cache_locks', ['key' => 'old-lock']);
        $this->assertDatabaseHas('cache_locks', ['key' => 'fresh-lock']);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'fresh-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old@example.test']);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'fresh@example.test']);
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertSame($now->copy()->subDay()->timestamp, (int) DB::table('jobs')->value('available_at'));
        $this->assertDatabaseMissing('failed_jobs', ['uuid' => 'old-failed']);
        $this->assertDatabaseHas('failed_jobs', ['uuid' => 'fresh-failed']);
        $this->assertDatabaseMissing('job_batches', ['id' => 'old-batch']);
        $this->assertDatabaseHas('job_batches', ['id' => 'fresh-batch']);
        // Activity log penting disimpan permanen secara default.
        $this->assertDatabaseHas('activity_logs', ['action' => 'old.action']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'fresh.action']);
    }

    public function test_activity_logs_are_only_pruned_when_retention_is_explicitly_enabled(): void
    {
        config(['retention.activity_logs_days' => 180]);

        DB::table('activity_logs')->insert([
            ['user_id' => null, 'action' => 'old.action', 'description' => 'Old', 'created_at' => now()->subDays(181)],
            ['user_id' => null, 'action' => 'fresh.action', 'description' => 'Fresh', 'created_at' => now()->subDays(10)],
        ]);

        $this->artisan('system:prune')->assertSuccessful();

        $this->assertDatabaseMissing('activity_logs', ['action' => 'old.action']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'fresh.action']);
    }

    public function test_dry_run_reports_without_deleting(): void
    {
        config(['retention.activity_logs_days' => 180]);

        DB::table('activity_logs')->insert([
            'user_id' => null,
            'action' => 'old.action',
            'description' => 'Old',
            'created_at' => now()->subDays(200),
        ]);
        DB::table('cache')->insert([
            'key' => 'old-cache',
            'value' => 'x',
            'expiration' => now()->subMinute()->timestamp,
        ]);

        $this->artisan('system:prune', ['--dry-run' => true])
            ->expectsOutputToContain('Simulasi pembersihan data sistem:')
            ->expectsOutputToContain('- activity_logs: 1')
            ->assertSuccessful();

        $this->assertDatabaseHas('activity_logs', ['action' => 'old.action']);
        $this->assertDatabaseHas('cache', ['key' => 'old-cache']);
    }

    public function test_log_files_are_pruned_and_oversized_log_is_trimmed(): void
    {
        $dir = storage_path('framework/testing/prune-logs-'.uniqid());
        File::ensureDirectoryExists($dir);

        try {
            config(['retention.log_dir' => $dir]);

            $oldLog = $dir.'/old.log';
            $largeLog = $dir.'/laravel.log';
            $freshLog = $dir.'/fresh.log';

            file_put_contents($oldLog, "old\n");
            touch($oldLog, now()->subDays(20)->timestamp);
            file_put_contents($freshLog, "fresh\n");
            file_put_contents($largeLog, str_repeat('x', 1200000));
            config(['retention.log_file_max_mb' => 1]);

            $this->artisan('system:prune', ['--dry-run' => true])->assertSuccessful();
            $this->assertFileExists($oldLog);
            $this->assertGreaterThan(1000000, filesize($largeLog));

            $this->artisan('system:prune')->assertSuccessful();

            $this->assertFileDoesNotExist($oldLog);
            $this->assertFileExists($freshLog);
            $this->assertLessThan(1000000, filesize($largeLog));
            $this->assertStringStartsWith('[log dipangkas otomatis', (string) file_get_contents($largeLog));
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_prune_command_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events());
        $command = $events->first(
            fn ($event) => str_contains((string) $event->command, 'system:prune')
        );

        $this->assertNotNull($command);
        $this->assertSame('15 * * * *', $command->expression);
    }
}
