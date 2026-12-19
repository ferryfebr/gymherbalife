<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\KtpStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeDemoData extends Command
{
    protected $signature = 'demo:purge {--dry-run : Tampilkan jumlah data demo yang akan dihapus tanpa menghapus}';

    protected $description = 'Hapus data demo (transaksi demo, customer demo, menu demo) tanpa menghapus produk, pengaturan, dan transaksi asli';

    private const DEMO_CUSTOMER_PHONES = [
        '6281356712201',
        '6281356712202',
        '6281356712203',
        '6281356712204',
    ];

    private const DEMO_MENU_NAMES = [
        'Shake Vanila',
        'Teh Herbal Lemon',
    ];

    public function handle(KtpStorage $ktp): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $transactionIds = Transaction::query()
            ->where('client_token', 'like', 'demo-transaction-%')
            ->pluck('id')
            ->all();

        $itemIds = DB::table('transaction_items')
            ->whereIn('transaction_id', $transactionIds)
            ->pluck('id')
            ->all();

        $customerIds = Customer::query()
            ->whereIn('phone', self::DEMO_CUSTOMER_PHONES)
            ->pluck('id')
            ->all();

        $menuIds = Menu::withTrashed()
            ->whereIn('name', self::DEMO_MENU_NAMES)
            ->pluck('id')
            ->all();

        $stockMovementCount = DB::table('stock_movements')
            ->where('reference_type', 'transaction')
            ->whereIn('reference_id', $transactionIds)
            ->count();

        $menuStockMovementCount = DB::table('menu_stock_movements')
            ->where('reference_type', 'transaction')
            ->whereIn('reference_id', $transactionIds)
            ->count();

        $summary = [
            'transaksi_demo' => count($transactionIds),
            'item_transaksi_demo' => count($itemIds),
            'customer_demo' => count($customerIds),
            'menu_demo' => count($menuIds),
            'mutasi_stok_demo' => $stockMovementCount,
            'mutasi_stok_menu_demo' => $menuStockMovementCount,
        ];

        if ($dryRun) {
            $this->info('Simulasi hapus data demo:');

            foreach ($summary as $label => $total) {
                $this->line("- {$label}: {$total}");
            }

            return self::SUCCESS;
        }

        DB::transaction(function () use ($transactionIds, $itemIds, $customerIds, $menuIds, $ktp): void {
            if ($transactionIds !== []) {
                $demoDeltas = DB::table('stock_movements')
                    ->where('reference_type', 'transaction')
                    ->whereIn('reference_id', $transactionIds)
                    ->selectRaw('product_id, SUM(qty) as total_qty')
                    ->groupBy('product_id')
                    ->get();

                foreach ($demoDeltas as $delta) {
                    $product = Product::withTrashed()->lockForUpdate()->find($delta->product_id);

                    if ($product !== null) {
                        // Kembalikan efek stok transaksi demo; efek transaksi asli tetap dipertahankan.
                        $product->forceFill(['stock' => $product->stock - (int) $delta->total_qty])->save();
                    }
                }

                $demoMenuDeltas = DB::table('menu_stock_movements')
                    ->where('reference_type', 'transaction')
                    ->whereIn('reference_id', $transactionIds)
                    ->selectRaw('menu_id, SUM(qty) as total_qty')
                    ->groupBy('menu_id')
                    ->get();

                foreach ($demoMenuDeltas as $delta) {
                    $menu = Menu::withTrashed()->lockForUpdate()->find($delta->menu_id);

                    if ($menu !== null) {
                        $menu->forceFill(['stock' => $menu->stock - (int) $delta->total_qty])->save();
                    }
                }

                if ($itemIds !== []) {
                    DB::table('transaction_item_addons')->whereIn('transaction_item_id', $itemIds)->delete();
                }

                DB::table('transaction_items')->whereIn('transaction_id', $transactionIds)->delete();
                DB::table('gym_passes')->whereIn('transaction_id', $transactionIds)->delete();
                DB::table('cash_movements')->whereIn('transaction_id', $transactionIds)->delete();
                DB::table('stock_movements')
                    ->where('reference_type', 'transaction')
                    ->whereIn('reference_id', $transactionIds)
                    ->delete();
                DB::table('menu_stock_movements')
                    ->where('reference_type', 'transaction')
                    ->whereIn('reference_id', $transactionIds)
                    ->delete();
                DB::table('transactions')->whereIn('id', $transactionIds)->delete();
            }

            foreach (Menu::withTrashed()->whereIn('id', $menuIds)->get() as $menu) {
                $menu->options()->delete();
                DB::table('menu_stock_movements')->where('menu_id', $menu->id)->delete();
                $menu->forceDelete();
            }

            foreach (Customer::query()->whereIn('id', $customerIds)->get() as $customer) {
                $ktp->delete($customer->ktp_photo_path);
                $customer->delete();
            }
        });

        $this->info('Data demo berhasil dihapus (produk, pengaturan, dan transaksi asli tetap aman):');

        foreach ($summary as $label => $total) {
            $this->line("- {$label}: {$total}");
        }

        return self::SUCCESS;
    }
}
