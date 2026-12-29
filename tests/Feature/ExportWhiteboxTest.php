<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\CsvExporter;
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
        $lines = preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', $content));
        $headerIndex = $this->findHeaderIndex($lines);

        $this->assertNotSame(-1, $headerIndex);
        $this->assertSame('LAPORAN TRANSAKSI PENJUALAN', $lines[0]);
        $this->assertStringContainsString('Periode;', $content);

        $header = str_getcsv($lines[$headerIndex], ';');
        $row = str_getcsv($lines[$headerIndex + 1], ';');

        $this->assertCount(15, $header);
        $this->assertCount(15, $row);
        $this->assertSame('No. Invoice', $header[0]);
        $this->assertSame('Subtotal (Rp)', $header[6]);
        $this->assertSame('Status Pembayaran', $header[10]);
        $this->assertSame('Metode Pembayaran', $header[11]);
        $this->assertSame('Status Transaksi', $header[12]);
        $this->assertSame('Pass Gym', $header[13]);
        $this->assertSame('Alasan Batal', $header[14]);
        $this->assertSame('Lunas', $row[10]);
        $this->assertSame('Tunai', $row[11]);
        $this->assertSame('Selesai', $row[12]);
        $this->assertSame('Rp 100.000', $row[6]);
        $this->assertMatchesRegularExpression('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}$#', $row[1]);
        $this->assertStringContainsString('TOTAL (', $content);
        $this->assertStringContainsString('Rp 100.000', $content);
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

        $this->assertSame(505, substr_count($content, 'INV-TEST-'));
        $this->assertStringContainsString('INV-TEST-0001', $content);
        $this->assertStringContainsString('INV-TEST-0505', $content);
    }

    public function test_all_export_types_return_tidy_csv_with_matching_columns(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        $shift = Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 50000,
            'status' => 'open',
        ]);
        $tier = MemberTier::create([
            'name' => 'Diskon 25%',
            'level' => 1,
            'min_spend' => 600000,
            'discount_percent' => 25,
            'is_active' => true,
        ]);
        $customer = Customer::factory()->create([
            'name' => 'Member Ekspor',
            'phone' => '6281200000099',
            'is_member' => true,
            'member_tier_id' => $tier->id,
            'opening_spend' => 600000,
            'lifetime_spend' => 600000,
            'member_since' => today(),
            'created_by' => $owner->id,
        ]);
        $product = Product::factory()->create(['name' => 'PRODUK EKSPOR', 'price' => 100000, 'stock' => 10]);
        $menu = Menu::factory()->create(['name' => 'Menu Ekspor', 'price' => 50000, 'cost' => 0, 'stock' => 10, 'is_active' => true]);

        app(CheckoutService::class)->complete(
            new CheckoutData(
                clientToken: Str::uuid()->toString(),
                items: [
                    ['type' => 'product', 'id' => $product->id, 'qty' => 1],
                    ['type' => 'menu', 'id' => $menu->id, 'qty' => 1],
                ],
                paymentMethod: PaymentMethod::Cash,
                customerId: $customer->id,
                amountPaid: 150000,
                shiftId: $shift->id,
            ),
            $cashier
        );

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => 'product.updated',
            'description' => "Catatan baris pertama\nbaris kedua",
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $types = ['transactions', 'members', 'daily', 'top-products', 'activity-logs', 'stock'];

        foreach ($types as $type) {
            $response = $this->actingAs($owner)->get(route('admin.export', [
                'type' => $type,
                'preset' => 'month',
            ]));

            $response->assertOk();
            $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

            $content = $response->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $content, "BOM hilang pada ekspor {$type}");
            $this->assertStringContainsString("\r\n", $content, "Baris CSV {$type} harus CRLF");

            $lines = preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', $content));
            $headerIndex = $this->findHeaderIndex($lines);
            $this->assertNotSame(-1, $headerIndex, "Header {$type} tidak ditemukan");

            $header = str_getcsv($lines[$headerIndex], ';');

            $this->assertGreaterThanOrEqual(3, count($header), "Header {$type} tidak lengkap");
            $this->assertStringContainsString(';', $lines[$headerIndex]);

            $dataRows = 0;

            foreach (array_slice($lines, $headerIndex + 1) as $line) {
                if (trim($line) === '') {
                    continue;
                }

                $columns = str_getcsv($line, ';');

                if (count($columns) === 1) {
                    continue;
                }

                $this->assertCount(count($header), $columns, "Jumlah kolom tidak sama pada ekspor {$type}");
                $dataRows++;
            }

            $this->assertGreaterThanOrEqual(1, $dataRows, "Data ekspor {$type} kosong");

            if ($type === 'transactions') {
                $this->assertStringContainsString('Diskon 25%', $content);
                $this->assertStringContainsString('Rp 150.000', $content);
            }

            if ($type === 'members') {
                $this->assertStringContainsString('Member Ekspor', $content);
                $this->assertStringContainsString('Diskon 25%', $content);
                $this->assertStringContainsString('0812-0000-0099', $content);
                $this->assertStringContainsString('Rp 600.000', $content);
            }

            if ($type === 'top-products') {
                $this->assertStringContainsString('PRODUK EKSPOR', $content);
                $this->assertStringContainsString('LAPORAN PRODUK TERLARIS', $content);
            }

            if ($type === 'activity-logs') {
                $this->assertStringContainsString('Produk diubah', $content);
                $this->assertStringContainsString('Catatan baris pertama baris kedua', $content);
                $this->assertStringContainsString('LOG AKTIVITAS APLIKASI', $content);
            }

            if ($type === 'daily') {
                $this->assertStringContainsString('LAPORAN PENJUALAN HARIAN', $content);
                $this->assertStringContainsString('TOTAL', $content);
            }

            if ($type === 'stock') {
                $this->assertStringContainsString('PRODUK EKSPOR', $content);
                $this->assertStringContainsString('Menu Ekspor', $content);
                $this->assertStringContainsString('Terjual', $content);
            }
        }
    }

    public function test_shift_export_is_tidy_and_forbidden_for_cashier(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->cashier()->create();
        Shift::create([
            'user_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => 50000,
            'status' => 'open',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.shifts.export'));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $lines = preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', $content));
        $headerIndex = $this->findHeaderIndex($lines);
        $header = str_getcsv($lines[$headerIndex], ';');
        $row = str_getcsv($lines[$headerIndex + 1], ';');

        $this->assertSame('LAPORAN SHIFT KASIR', $lines[0]);
        $this->assertSame('Waktu Buka', $header[0]);
        $this->assertSame('Kas Awal (Rp)', $header[3]);
        $this->assertCount(count($header), $row);
        $this->assertMatchesRegularExpression('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}$#', $row[0]);
        $this->assertSame('Rp 50.000', $row[3]);
        $this->assertStringContainsString('TOTAL', $content);

        $this->actingAs($cashier)
            ->get(route('admin.shifts.export'))
            ->assertForbidden();
    }

    public function test_csv_exporter_keeps_cells_on_one_line(): void
    {
        $csv = app(CsvExporter::class);

        $this->assertSame('baris satu baris dua', $csv->sanitize("baris satu\r\nbaris dua"));
        $this->assertSame("'=1+1", $csv->sanitize('=1+1'));
        $this->assertSame('Rp 1.250.000', $csv->rupiah(1250000));
        $this->assertSame('Rp -5.000', $csv->rupiah(-5000));
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function findHeaderIndex(array $lines): int
    {
        foreach ($lines as $index => $line) {
            if (trim($line) === '' || count(str_getcsv($line, ';')) < 3) {
                continue;
            }

            return $index;
        }

        return -1;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function checkout(
        User $cashier,
        int $productId,
        PaymentStatus $status,
        array $overrides = []
    ): Transaction {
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
