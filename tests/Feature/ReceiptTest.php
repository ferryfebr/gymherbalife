<?php

namespace Tests\Feature;

use App\Enums\MenuOptionKind;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\ReceiptService;
use App\Services\SettingService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        $settings = app(SettingService::class);
        $settings->set('store_name', 'Herbalife Test', null);
        $settings->set('store_address', 'Jalan Contoh 1', null);
        $settings->set('store_phone', '081200000000', null);
        $settings->set('receipt_footer', 'Terima kasih', null);
    }

    public function test_receipt_contains_expected_data_and_respects_width(): void
    {
        [$transaction, $cashier] = $this->makeTransaction();

        $service = app(ReceiptService::class);
        $receipt = $service->render($transaction);

        $lines = preg_split('/\r?\n/', $receipt);

        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(48, mb_strlen($line));
        }

        $this->assertStringContainsString('Herbalife Test', $receipt);
        $this->assertStringContainsString($transaction->invoice_no, $receipt);
        $this->assertStringContainsString('Kasir: '.$cashier->name, $receipt);
        $this->assertStringContainsString('Customer: Member Uji (Tier 1)', $receipt);
        $this->assertStringContainsString('Produk Uji', $receipt);
        $this->assertStringContainsString('Menu Uji', $receipt);
        $this->assertStringContainsString('Extra Uji', $receipt);
        $this->assertStringContainsString('Diskon 22%', $receipt);
        $this->assertStringContainsString('66.000', $receipt);
        $this->assertStringContainsString('282.000', $receipt);
        $this->assertStringContainsString('18.000', $receipt);
        $this->assertStringContainsString('Akses gym', $receipt);
        $this->assertStringContainsString('Terima kasih', $receipt);
        $this->assertStringContainsString('Created by: Masakseni', $receipt);
        $this->assertStringNotContainsStringIgnoringCase('ktp', $receipt);
    }

    public function test_receipt_supports_48_columns_and_rawbt_url(): void
    {
        [$transaction] = $this->makeTransaction();

        $service = app(ReceiptService::class);
        $this->assertSame(48, $service->width());

        $receipt = $service->render($transaction);

        foreach (preg_split('/\r?\n/', $receipt) as $line) {
            $this->assertLessThanOrEqual(48, mb_strlen($line));
        }

        $rawbt = $service->rawbtUrl($receipt);
        $this->assertStringStartsWith('rawbt:base64,', $rawbt);
        $payload = base64_decode(substr($rawbt, strlen('rawbt:base64,')));
        $this->assertStringStartsWith("\x1B@", $payload);
        $this->assertStringContainsString("\x1D\x57\x40\x02", $payload);
        $this->assertStringContainsString("\x1B!\x18", $payload);
        $this->assertStringContainsString("\x1B!\x08", $payload);
        $this->assertStringContainsString('Created by: Masakseni', $payload);
        $this->assertStringEndsWith("\x1B\x64\x03\x1D\x56\x42\x00", $payload);
        $stripped = str_replace(["\x1B!\x18", "\x1B!\x08", "\x1B!\x00"], '', $payload);
        $this->assertStringContainsString($receipt, $stripped);
    }

    public function test_receipt_supports_58mm_width_and_rawbt_url(): void
    {
        app(SettingService::class)->set('receipt_width', '32', null);
        [$transaction] = $this->makeTransaction();

        $service = app(ReceiptService::class);
        $this->assertSame(32, $service->width());

        $receipt = $service->render($transaction);

        foreach (preg_split('/\r?\n/', $receipt) as $line) {
            $this->assertLessThanOrEqual(32, mb_strlen($line));
        }

        $payload = base64_decode(substr($service->rawbtUrl($receipt), strlen('rawbt:base64,')));
        $this->assertStringContainsString("\x1D\x57\x80\x01", $payload);
    }

    public function test_receipt_endpoint_returns_json_and_plain_text(): void
    {
        [$transaction, $cashier] = $this->makeTransaction();

        $json = $this->actingAs($cashier)->getJson(route('transactions.receipt', $transaction));
        $json->assertOk()
            ->assertJsonStructure(['receipt', 'receipt_html', 'width', 'rawbt_url'])
            ->assertJsonPath('width', 48);
        $this->assertStringContainsString('receipt-store-line', (string) $json->json('receipt_html'));
        $this->assertStringContainsString('receipt-total-line', (string) $json->json('receipt_html'));

        $text = $this->actingAs($cashier)->get(route('transactions.receipt', $transaction));
        $text->assertOk();
        $text->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertStringContainsString($transaction->invoice_no, $text->getContent());
    }

    public function test_guest_cannot_access_receipt_endpoint(): void
    {
        [$transaction] = $this->makeTransaction();

        $this->get(route('transactions.receipt', $transaction))
            ->assertRedirect(route('login'));
    }

    /**
     * @return array{0: Transaction, 1: User}
     */
    private function makeTransaction(): array
    {
        $cashier = User::factory()->cashier()->create(['name' => 'Kasir Uji']);
        $tier = MemberTier::create([
            'name' => 'Tier 1',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 22,
            'is_active' => true,
        ]);
        $customer = Customer::factory()->create([
            'name' => 'Member Uji',
            'phone' => '6281200000010',
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
        ]);
        $product = Product::factory()->create([
            'name' => 'Produk Uji',
            'price' => 300000,
            'stock' => 5,
        ]);
        $menu = Menu::factory()->create(['name' => 'Menu Uji', 'is_active' => true]);
        $variant = MenuOption::factory()->create([
            'menu_id' => $menu->id,
            'kind' => MenuOptionKind::Variant,
            'name' => 'Varian Uji',
            'price' => 40000,
            'is_active' => true,
        ]);
        $addon = MenuOption::factory()->addon()->create([
            'menu_id' => $menu->id,
            'name' => 'Extra Uji',
            'price' => 8000,
            'is_active' => true,
        ]);

        $transaction = app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: 'receipt-test-token',
                items: [
                    ['type' => 'product', 'id' => $product->id, 'qty' => 1],
                    [
                        'type' => 'menu',
                        'id' => $menu->id,
                        'qty' => 1,
                        'variant_id' => $variant->id,
                        'addon_ids' => [$addon->id],
                    ],
                ],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer->id,
                amountPaid: 300000,
            ),
            $cashier
        );

        return [$transaction, $cashier];
    }
}
