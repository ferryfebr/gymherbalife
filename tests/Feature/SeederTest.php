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
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_is_idempotent_and_does_not_overwrite_settings(): void
    {
        $this->seed(ProductionSeeder::class);

        Setting::query()->where('key', 'store_name')->update(['value' => 'Toko Kustom']);

        $this->seed(ProductionSeeder::class);

        $this->assertSame(1, User::query()->where('username', 'owner')->count());
        $this->assertSame(count(SettingService::KEYS), Setting::query()->count());
        $this->assertDatabaseCount('member_tiers', 4);
        $this->assertDatabaseHas('member_tiers', ['level' => 1, 'name' => 'Diskon 25%']);
        $this->assertDatabaseHas('member_tiers', ['level' => 4, 'name' => 'Diskon 50%']);
        $this->assertSame('Toko Kustom', Setting::query()->where('key', 'store_name')->value('value'));

        $owner = User::query()->where('username', 'owner')->firstOrFail();
        $this->assertTrue($owner->isOwner());
        $this->assertTrue(Hash::check('owner123', $owner->password));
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

    public function test_owner_seeder_creates_owner_with_seeded_password(): void
    {
        $this->seed(OwnerSeeder::class);

        $owner = User::query()->where('username', 'owner')->firstOrFail();

        $this->assertTrue($owner->isOwner());
        $this->assertTrue($owner->is_active);
        $this->assertTrue(Hash::check('owner123', $owner->password));
    }
}
