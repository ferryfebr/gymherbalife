<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExportWhiteboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    public function test_transactions_csv_header_matches_row_columns(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5]);

        $this->checkout($cashier, $product->id, PaymentStatus::Paid, ['amountPaid' => 100000]);

        $response = $this->actingAs($owner)->get(route('admin.export', ['type' => 'transactions']));
        $response->assertOk();

        $content = $response->streamedContent();
        $lines = preg_split('/\r\n|\n|\r/', trim($content));
        $header = str_getcsv(preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]));
        $row = str_getcsv($lines[1]);

        $this->assertCount(15, $header);
        $this->assertCount(15, $row);
        $this->assertSame('Status bayar', $header[10]);
        $this->assertSame('Metode', $header[11]);
        $this->assertSame('Status', $header[12]);
        $this->assertSame('Pass gym', $header[13]);
        $this->assertSame('Alasan void', $header[14]);
        $this->assertSame('Lunas', $row[10]);
        $this->assertSame('Tunai', $row[11]);
        $this->assertSame('Selesai', $row[12]);
    }

    public function test_transactions_csv_applies_payment_status_filter(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10]);

        $paid = $this->checkout($cashier, $product->id, PaymentStatus::Paid, ['amountPaid' => 100000]);
        $unpaid = $this->checkout($cashier, $product->id, PaymentStatus::Unpaid);

        $response = $this->actingAs($owner)->get(route('admin.export', [
            'type' => 'transactions',
            'payment_status' => 'unpaid',
        ]));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString($unpaid->invoice_no, $content);
        $this->assertStringNotContainsString($paid->invoice_no, $content);
    }

    public function test_transactions_csv_does_not_skip_rows_when_date_order_differs_from_id_order(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $base = now()->startOfMonth()->addHour();
        $rows = [];

        for ($i = 1; $i <= 505; $i++) {
            $rows[] = [
                'invoice_no' => sprintf('INV-TEST-%04d', $i),
                'client_token' => 'bulk-export-token-'.$i,
                'cashier_id' => $cashier->id,
                'customer_label' => 'Umum',
                'subtotal' => 1000,
                'discount_total' => 0,
                'grand_total' => 1000,
                'spend_amount' => 0,
                'points_earned' => 0,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'amount_paid' => 1000,
                'change_amount' => 0,
                'discount_percent_applied' => 0,
                'gym_pass_issued' => false,
                'status' => 'completed',
                // Sengaja dibalik: id kecil punya tanggal lebih baru.
                'paid_at' => $base->copy()->addMinutes(505 - $i),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('transactions')->insert($chunk);
        }

        $response = $this->actingAs($owner)->get(route('admin.export', [
            'type' => 'transactions',
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to' => now()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk();
        $content = $response->streamedContent();
        $lines = preg_split('/\r\n|\n|\r/', trim($content));

        $this->assertCount(506, $lines);
        $this->assertStringContainsString('INV-TEST-0001', $content);
        $this->assertStringContainsString('INV-TEST-0505', $content);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function checkout(
        User $cashier,
        int $productId,
        PaymentStatus $status,
        array $overrides = []
    ): \App\Models\Transaction {
        // Helper mengembalikan transaksi yang baru dibuat lewat service resmi.
        return app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [['type' => 'product', 'id' => $productId, 'qty' => 1]],
                paymentStatus: $status,
                paymentMethod: $status === PaymentStatus::Paid ? PaymentMethod::Cash : null,
                amountPaid: $overrides['amountPaid'] ?? null,
            ),
            $cashier
        );
    }
}
