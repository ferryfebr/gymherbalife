<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_cashier_must_open_shift_before_pos(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertRedirect(route('shifts.index'));
    }

    public function test_cashier_can_open_shift_and_pos_becomes_available(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->post(route('shifts.open'), ['opening_cash' => 50000])
            ->assertRedirect(route('pos.index'));

        $shift = Shift::query()->firstOrFail();
        $this->assertSame(50000, $shift->opening_cash);
        $this->assertTrue($shift->isOpen());

        $this->actingAs($cashier)->get(route('pos.index'))->assertOk();
    }

    public function test_shift_cannot_be_opened_twice(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->post(route('shifts.open'), ['opening_cash' => 50000]);

        $this->actingAs($cashier)
            ->post(route('shifts.open'), ['opening_cash' => 10000])
            ->assertSessionHasErrors('opening_cash');

        $this->assertSame(1, Shift::query()->count());
    }

    public function test_close_shift_calculates_expected_cash_and_difference(): void
    {
        $cashier = User::factory()->cashier()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 50000,
            'status' => 'open',
        ]);

        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $product->id, 'qty' => 1]],
                paymentMethod: PaymentMethod::Cash,
                amountPaid: 100000,
                shiftId: $shift->id,
            ),
            $cashier
        );

        $this->actingAs($cashier)
            ->post(route('shifts.close', $shift), [
                'closing_cash' => 140000,
                'closing_note' => 'Ada selisih kurang 10.000',
            ])
            ->assertRedirect(route('shifts.index'));

        $shift->refresh();
        $this->assertSame(150000, $shift->expected_cash);
        $this->assertSame(140000, $shift->closing_cash);
        $this->assertSame(-10000, $shift->difference);
        $this->assertFalse($shift->isOpen());
    }

    public function test_difference_requires_note_and_negative_closing_is_rejected(): void
    {
        $cashier = User::factory()->cashier()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 50000,
            'status' => 'open',
        ]);

        $this->actingAs($cashier)
            ->post(route('shifts.close', $shift), ['closing_cash' => 40000])
            ->assertSessionHasErrors('closing_note');

        $this->actingAs($cashier)
            ->post(route('shifts.close', $shift), ['closing_cash' => -1, 'closing_note' => 'Tes'])
            ->assertSessionHasErrors('closing_cash');
    }

    public function test_shift_from_previous_day_blocks_pos_until_closed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 09:00', config('app.timezone')));

        $cashier = User::factory()->cashier()->create();
        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => Carbon::parse('2026-11-29 09:00', config('app.timezone')),
            'opening_cash' => 50000,
            'status' => 'open',
        ]);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertRedirect(route('shifts.index'))
            ->assertSessionHas('error');
    }

    public function test_cashier_only_sees_own_shift_history(): void
    {
        $cashierA = User::factory()->cashier()->create(['name' => 'Kasir A']);
        $cashierB = User::factory()->cashier()->create(['name' => 'Kasir B']);

        Shift::create(['user_id' => $cashierA->id, 'opened_at' => now(), 'opening_cash' => 10000, 'status' => 'closed', 'closing_cash' => 10000, 'expected_cash' => 10000, 'difference' => 0, 'closed_at' => now()]);
        Shift::create(['user_id' => $cashierB->id, 'opened_at' => now(), 'opening_cash' => 20000, 'status' => 'closed', 'closing_cash' => 20000, 'expected_cash' => 20000, 'difference' => 0, 'closed_at' => now()]);

        $this->actingAs($cashierA)
            ->get(route('shifts.index'))
            ->assertOk()
            ->assertSee('Kasir A')
            ->assertDontSee('Kasir B');

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)
            ->get(route('shifts.index'))
            ->assertOk()
            ->assertSee('Kasir A')
            ->assertSee('Kasir B');
    }
}
