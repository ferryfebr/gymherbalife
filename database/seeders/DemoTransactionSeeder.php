<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\PricingService;
use App\Services\VoidService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $cashier = User::query()->where('username', 'kasir')->first();
        $owner = User::query()->where('role', Role::Owner)->first();

        if ($cashier === null || $owner === null) {
            throw new RuntimeException('DemoCashierSeeder dan owner harus tersedia sebelum transaksi demo.');
        }

        $customers = Customer::query()->orderBy('id')->get();

        // Stok katalog produksi sengaja dikosongkan; untuk data demo lokal beri stok sementara.
        Product::query()->where('stock', '<=', 0)->update(['stock' => 100]);
        Menu::query()->where('stock', '<=', 0)->update(['stock' => 50]);

        $checkout = app(CheckoutService::class);
        $pricing = app(PricingService::class);

        for ($i = 1; $i <= 40; $i++) {
            $token = 'demo-transaction-'.$i;

            if (Transaction::query()->where('client_token', $token)->exists()) {
                continue;
            }

            $items = [];
            $scenario = $i % 3;

            if ($scenario !== 1) {
                $product = Product::query()
                    ->where('is_active', true)
                    ->where('stock', '>', 0)
                    ->inRandomOrder()
                    ->first();

                if ($product !== null) {
                    $items[] = [
                        'type' => 'product',
                        'id' => $product->id,
                        'qty' => 1,
                    ];
                }
            }

            if ($scenario !== 0) {
                $availableMenus = Menu::query()
                    ->where('is_active', true)
                    ->where('stock', '>', 0)
                    ->orderBy('id')
                    ->get();

                if ($availableMenus->isNotEmpty()) {
                    $menu = $availableMenus[$i % $availableMenus->count()];

                    $items[] = [
                        'type' => 'menu',
                        'id' => $menu->id,
                        'qty' => 1,
                    ];
                }
            }

            if ($items === []) {
                continue;
            }

            $customer = ($i % 7 === 0 || $customers->isEmpty())
                ? null
                : $customers[$i % $customers->count()];

            $paymentStatus = $i % 9 === 0 ? PaymentStatus::Unpaid : PaymentStatus::Paid;
            $paymentMethod = match ($i % 3) {
                0 => PaymentMethod::Cash,
                1 => PaymentMethod::Qris,
                default => PaymentMethod::Transfer,
            };

            $amountPaid = null;

            if ($paymentStatus === PaymentStatus::Unpaid) {
                $paymentMethod = null;
            } elseif ($paymentMethod === PaymentMethod::Cash) {
                $cart = $pricing->price($items, $customer);
                $amountPaid = (int) (ceil($cart['grand_total'] / 50000) * 50000);
            }

            $paidAt = Carbon::now()
                ->startOfDay()
                ->subDays(($i % 30) + 1)
                ->setTime(9 + ($i % 10), ($i * 7) % 60);

            $checkout->complete(
                new CheckoutData(
                    clientToken: $token,
                    items: $items,
                    paymentStatus: $paymentStatus,
                    paymentMethod: $paymentMethod,
                    customerId: $customer?->id,
                    amountPaid: $amountPaid,
                    notes: 'Data demo',
                    paidAt: $paidAt,
                ),
                $cashier
            );
        }

        foreach ([5, 17] as $number) {
            $transaction = Transaction::query()
                ->where('client_token', 'demo-transaction-'.$number)
                ->first();

            if ($transaction !== null && ! $transaction->isVoid()) {
                app(VoidService::class)->void(
                    $transaction,
                    'Pembatalan data demo',
                    $owner
                );
            }
        }
    }
}
