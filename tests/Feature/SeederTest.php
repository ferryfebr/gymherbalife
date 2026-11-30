<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\OwnerSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_is_idempotent_and_does_not_overwrite_settings(): void
    {
        $this->setEnv('SEED_OWNER_USERNAME', 'owner_test');
        $this->setEnv('SEED_OWNER_NAME', 'Owner Test');
        $this->setEnv('SEED_OWNER_PASSWORD', 'owner-password-123');

        try {
            $this->seed(ProductionSeeder::class);

            Setting::query()->where('key', 'store_name')->update(['value' => 'Toko Kustom']);

            $this->seed(ProductionSeeder::class);

            $this->assertSame(1, User::query()->where('username', 'owner_test')->count());
            $this->assertSame(count(SettingService::KEYS), Setting::query()->count());
            $this->assertDatabaseCount('member_tiers', 5);
            $this->assertSame('Toko Kustom', Setting::query()->where('key', 'store_name')->value('value'));

            $owner = User::query()->where('username', 'owner_test')->firstOrFail();
            $this->assertTrue($owner->isOwner());
            $this->assertTrue($owner->must_change_password);
            $this->assertTrue(Hash::check('owner-password-123', $owner->password));
        } finally {
            $this->unsetEnv('SEED_OWNER_USERNAME');
            $this->unsetEnv('SEED_OWNER_NAME');
            $this->unsetEnv('SEED_OWNER_PASSWORD');
        }
    }

    public function test_setting_seeder_does_not_overwrite_existing_value(): void
    {
        Setting::create([
            'key' => 'store_name',
            'value' => 'Nama Dari Owner',
            'updated_at' => now(),
        ]);

        $this->seed(SettingSeeder::class);

        $this->assertSame(
            'Nama Dari Owner',
            Setting::query()->where('key', 'store_name')->value('value')
        );
    }

    public function test_owner_seeder_requires_password_from_environment(): void
    {
        $this->unsetEnv('SEED_OWNER_PASSWORD');

        $this->expectException(RuntimeException::class);

        $this->seed(OwnerSeeder::class);
    }

    private function setEnv(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    private function unsetEnv(string $key): void
    {
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    }
}
