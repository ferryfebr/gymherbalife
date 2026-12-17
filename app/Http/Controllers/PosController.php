<?php

namespace App\Http\Controllers;

use App\Enums\MenuOptionKind;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Product;
use App\Services\CheckoutData;
use App\Services\CheckoutService;
use App\Services\PhoneNormalizer;
use App\Services\ReceiptService;
use App\Services\SettingService;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(SettingService $settings, ShiftService $shifts): View
    {
        $shift = $shifts->activeFor(request()->user());
        abort_if($shift === null, 409, 'Shift belum dibuka.');

        return view('pos.index', [
            'shift' => $shift,
            'items' => $this->items(),
            'settings' => [
                'gym_bonus_min_total' => $settings->integer('gym_bonus_min_total'),
                'gym_close_time' => (string) $settings->get('gym_close_time', '21:00'),
                'gym_requires_product' => $settings->boolean('gym_bonus_requires_product'),
                'spend_includes_menu' => $settings->boolean('spend_includes_menu'),
                'store_name' => (string) $settings->get('store_name', config('app.name')),
                'routes' => [
                    'customers' => route('pos.customers.search'),
                    'quick_customer' => route('pos.customers.store'),
                    'items' => route('pos.items.search'),
                    'checkout' => route('pos.checkout'),
                ],
            ],
        ]);
    }

    public function searchCustomers(Request $request, PhoneNormalizer $phones): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim((string) ($data['q'] ?? ''));
        $customers = Customer::query()
            ->with('memberTier:id,name,discount_percent')
            ->when($term !== '', function ($query) use ($term, $phones) {
                if (preg_match('/^[0-9+\-\s()]+$/', $term) === 1) {
                    $normalized = $phones->normalize($term);

                    if ($phones->isValid($normalized)) {
                        $query->where('phone', 'like', "%{$normalized}%");

                        return;
                    }
                }

                $query->search($term);
            })
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json([
            'customers' => $customers->map(fn (Customer $customer) => $this->customerPayload($customer)),
        ]);
    }

    public function searchItems(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:product,menu'],
        ]);

        $items = $this->items(
            trim((string) ($data['q'] ?? '')),
            $data['type'] ?? null
        );

        return response()->json(['items' => $items]);
    }

    public function store(
        CheckoutRequest $request,
        CheckoutService $checkout,
        ReceiptService $receipts,
        ShiftService $shifts
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();

        $items = collect($validated['items'])
            ->map(fn (array $item) => [
                'type' => $item['type'],
                'id' => (int) $item['id'],
                'qty' => (int) $item['qty'],
                'variant_id' => isset($item['variant_id']) ? (int) $item['variant_id'] : null,
                'addon_ids' => array_map('intval', $item['addon_ids'] ?? []),
            ])
            ->values()
            ->all();

        $transaction = $checkout->complete(
            new CheckoutData(
                clientToken: $validated['client_token'],
                items: $items,
                paymentStatus: isset($validated['payment_status'])
                    ? PaymentStatus::from($validated['payment_status'])
                    : PaymentStatus::Paid,
                paymentMethod: isset($validated['payment_method'])
                    ? PaymentMethod::from($validated['payment_method'])
                    : null,
                customerId: isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
                amountPaid: isset($validated['amount_paid']) ? (int) $validated['amount_paid'] : null,
                notes: $validated['notes'] ?? null,
                paidAt: now(),
                shiftId: $shifts->activeFor($request->user())?->id,
            ),
            $request->user()
        );

        $transaction->loadMissing(['items.addons', 'gymPass']);
        $receipt = $receipts->render($transaction);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('pos.index')
                ->with('status', "Transaksi {$transaction->invoice_no} disimpan.");
        }

        return response()->json([
            'ok' => true,
            'transaction' => [
                'id' => $transaction->id,
                'invoice_no' => $transaction->invoice_no,
                'subtotal' => $transaction->subtotal,
                'discount_total' => $transaction->discount_total,
                'grand_total' => $transaction->grand_total,
                'points_earned' => $transaction->points_earned,
                'amount_paid' => $transaction->amount_paid,
                'change_amount' => $transaction->change_amount,
                'customer_label' => $transaction->customer_label,
                'gym_pass_issued' => $transaction->gym_pass_issued,
                'payment_status' => $transaction->payment_status->value,
                'gym_pass_expires_at' => $transaction->gymPass?->expires_at?->toIso8601String(),
                'receipt' => $receipt,
                'receipt_html' => $receipts->renderHtml($receipt),
                'receipt_width' => $receipts->width(),
                'rawbt_url' => $receipts->rawbtUrl($receipt),
                'items' => $transaction->items->map(fn ($item) => [
                    'name' => $item->name_snapshot,
                    'variant' => $item->variant_snapshot,
                    'qty' => $item->qty,
                    'line_total' => $item->line_total,
                    'addons' => $item->addons->map(fn ($addon) => [
                        'name' => $addon->name_snapshot,
                        'price' => $addon->price,
                    ]),
                ]),
            ],
        ]);
    }

    private function items(string $term = '', ?string $type = null): array
    {
        $products = collect();

        if ($type === null || $type === 'product') {
            $products = Product::query()
                ->where('is_active', true)
                ->when($term !== '', fn ($query) => $query->search($term))
                ->orderBy('name')
                ->limit($term === '' ? 200 : 30)
                ->get()
                ->map(fn (Product $product) => [
                    'key' => 'p-'.$product->id,
                    'type' => 'product',
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $product->price,
                    'points' => $product->points,
                    'stock' => $product->stock,
                ]);
        }

        $menus = collect();

        if ($type === null || $type === 'menu') {
            $menus = Menu::query()
                ->with(['options' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')])
                ->where('is_active', true)
                ->when($term !== '', fn ($query) => $query->search($term))
                ->orderBy('name')
                ->limit($term === '' ? 100 : 30)
                ->get()
                ->map(function (Menu $menu) {
                    $variants = $menu->options
                        ->where('kind', MenuOptionKind::Variant)
                        ->values()
                        ->map(fn ($option) => [
                            'id' => $option->id,
                            'name' => $option->name,
                            'price' => $option->price,
                        ])
                        ->all();

                    $addons = $menu->options
                        ->where('kind', MenuOptionKind::Addon)
                        ->values()
                        ->map(fn ($option) => [
                            'id' => $option->id,
                            'name' => $option->name,
                            'price' => $option->price,
                        ])
                        ->all();

                    return [
                        'key' => 'm-'.$menu->id,
                        'type' => 'menu',
                        'id' => $menu->id,
                        'name' => $menu->name,
                        'description' => $menu->description,
                        'variants' => $variants,
                        'addons' => $addons,
                        'price_from' => collect($variants)->min('price'),
                    ];
                })
                ->filter(fn (array $menu) => count($menu['variants']) > 0)
                ->values();
        }

        return $products
            ->concat($menus)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function customerPayload(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'phone_display' => $customer->phoneDisplay(),
            'is_member' => $customer->is_member,
            'tier_id' => $customer->member_tier_id,
            'tier' => $customer->memberTier?->name,
            'discount_percent' => (string) ($customer->memberTier?->discount_percent ?? '0'),
            'points' => $customer->points,
            'points_year' => $customer->points_year,
        ];
    }
}
