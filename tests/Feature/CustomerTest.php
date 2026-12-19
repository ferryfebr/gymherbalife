<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_is_normalized_and_customer_is_created(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.members.store'), [
            'name' => 'Budi',
            'phone' => '0812-3456-7890',
            'notes' => 'Catatan',
        ])->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        $this->assertSame('6281234567890', $customer->phone);
        $this->assertFalse($customer->is_member);
        $this->assertSame(0, $customer->lifetime_spend);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.created']);
    }

    public function test_duplicate_phone_is_rejected_after_normalization(): void
    {
        $owner = User::factory()->owner()->create();
        Customer::factory()->create(['phone' => '6281234567890']);

        $this->actingAs($owner)
            ->from(route('admin.members.create'))
            ->post(route('admin.members.store'), [
                'name' => 'Budi Lain',
                'phone' => '0812-3456-7890',
            ])
            ->assertSessionHasErrors('phone');

        $this->assertSame(1, Customer::query()->count());
    }

    public function test_old_member_can_be_imported_with_tier_and_opening_spend(): void
    {
        $owner = User::factory()->owner()->create();
        $tier = MemberTier::factory()->create([
            'level' => 1,
            'min_spend' => 600000,
        ]);

        $this->actingAs($owner)->post(route('admin.members.store'), [
            'name' => 'Member Lama',
            'phone' => '081200000001',
            'member_tier_id' => $tier->id,
            'opening_spend' => '600000',
        ])->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        $this->assertTrue($customer->is_member);
        $this->assertSame($tier->id, $customer->member_tier_id);
        $this->assertSame(600000, $customer->opening_spend);
        $this->assertSame(600000, $customer->lifetime_spend);
        $this->assertNotNull($customer->member_since);
        $this->assertDatabaseHas('member_tier_histories', [
            'customer_id' => $customer->id,
            'from_tier_id' => null,
            'to_tier_id' => $tier->id,
            'reason' => 'import',
        ]);
    }

    public function test_invalid_image_named_as_jpg_is_rejected(): void
    {
        $owner = User::factory()->owner()->create();
        Storage::fake('local');

        $file = UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg');

        $this->actingAs($owner)
            ->from(route('admin.members.create'))
            ->post(route('admin.members.store'), [
                'name' => 'KTP Palsu',
                'phone' => '081200000002',
                'ktp_photo' => $file,
            ])
            ->assertSessionHasErrors('ktp_photo');

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_ktp_is_required_for_member_when_setting_active(): void
    {
        $owner = User::factory()->owner()->create();
        $tier = MemberTier::factory()->create(['level' => 1, 'min_spend' => 0]);
        app(SettingService::class)->set('ktp_required', '1', $owner->id);

        $this->actingAs($owner)
            ->from(route('admin.members.create'))
            ->post(route('admin.members.store'), [
                'name' => 'Member Tanpa KTP',
                'phone' => '081200000003',
                'member_tier_id' => $tier->id,
            ])
            ->assertSessionHasErrors('ktp_photo');
    }

    public function test_owner_can_open_member_pages_and_search_by_phone(): void
    {
        $owner = User::factory()->owner()->create();
        $customer = Customer::factory()->create([
            'created_by' => $owner->id,
            'name' => 'Sari Contoh',
            'phone' => '6281200000002',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Sari Contoh');

        $this->actingAs($owner)
            ->get(route('admin.members.index', ['q' => '0812-0000-0002']))
            ->assertOk()
            ->assertSee('Sari Contoh');

        $this->actingAs($owner)
            ->get(route('admin.members.show', $customer))
            ->assertOk()
            ->assertSee('Sari Contoh');

        $this->actingAs($owner)
            ->get(route('admin.members.edit', $customer))
            ->assertOk()
            ->assertSee('0812-0000-0002');
    }

    public function test_owner_can_change_member_discount_from_detail_page(): void
    {
        $owner = User::factory()->owner()->create();
        $discount25 = MemberTier::factory()->create([
            'name' => 'Diskon 25%',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 25,
            'is_active' => true,
        ]);
        $discount50 = MemberTier::factory()->create([
            'name' => 'Diskon 50%',
            'level' => 2,
            'min_spend' => 20000000,
            'discount_percent' => 50,
            'is_active' => true,
        ]);
        $customer = Customer::factory()->create([
            'created_by' => $owner->id,
            'is_member' => true,
            'member_tier_id' => $discount25->id,
            'member_since' => today(),
        ]);

        $this->actingAs($owner)
            ->get(route('admin.members.show', $customer))
            ->assertOk()
            ->assertSee('Atur Diskon Member')
            ->assertSee('Diskon 25%');

        $this->actingAs($owner)->put(route('admin.members.discount.update', $customer), [
            'member_tier_id' => $discount50->id,
        ])->assertRedirect(route('admin.members.show', $customer));

        $this->assertSame($discount50->id, $customer->fresh()->member_tier_id);
        $this->assertDatabaseHas('member_tier_histories', [
            'customer_id' => $customer->id,
            'from_tier_id' => $discount25->id,
            'to_tier_id' => $discount50->id,
            'reason' => 'manual',
        ]);

        $this->actingAs($owner)->put(route('admin.members.discount.update', $customer), [
            'member_tier_id' => '',
        ])->assertRedirect(route('admin.members.show', $customer));

        $this->assertFalse($customer->fresh()->is_member);
        $this->assertNull($customer->fresh()->member_tier_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.updated']);
    }

    public function test_owner_can_upload_and_view_ktp_privately(): void
    {
        $owner = User::factory()->owner()->create();
        Storage::fake('local');

        $this->actingAs($owner)->post(route('admin.members.store'), [
            'name' => 'Pemilik KTP',
            'phone' => '081200000004',
            'ktp_photo' => UploadedFile::fake()->image('ktp.jpg', 320, 240),
        ])->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        $this->assertNotNull($customer->ktp_photo_path);
        $this->assertStringStartsWith('ktp/', $customer->ktp_photo_path);
        Storage::disk('local')->assertExists($customer->ktp_photo_path);

        $response = $this->actingAs($owner)->get(route('admin.members.ktp', $customer));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.ktp_viewed']);
    }

    public function test_cashier_cannot_view_ktp(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        Storage::fake('local');

        $this->actingAs($owner)->post(route('admin.members.store'), [
            'name' => 'Pemilik KTP',
            'phone' => '081200000005',
            'ktp_photo' => UploadedFile::fake()->image('ktp.jpg', 100, 100),
        ]);

        $customer = Customer::query()->firstOrFail();

        $this->actingAs($cashier)
            ->get(route('admin.members.ktp', $customer))
            ->assertForbidden();
    }
}
