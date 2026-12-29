<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuickCustomerRequest;
use App\Models\Customer;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class CustomerQuickController extends Controller
{
    public function store(
        QuickCustomerRequest $request,
        ActivityLogger $logger
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();

        $customer = Customer::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'ktp_photo_path' => null,
            'notes' => null,
            'is_member' => false,
            'member_tier_id' => null,
            'opening_spend' => 0,
            'lifetime_spend' => 0,
            'member_since' => null,
            'created_by' => $request->user()->id,
        ]);

        $logger->log('customer.created', $customer, "Customer {$customer->name} dibuat dari POS", [
            'name' => $customer->name,
            'phone' => $customer->phoneDisplay(),
        ]);

        $payload = [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'phone_display' => $customer->phoneDisplay(),
            'is_member' => false,
            'tier_id' => null,
            'tier' => null,
            'discount_percent' => '0.00',
        ];

        if (! $request->expectsJson()) {
            return redirect()
                ->route('pos.index')
                ->with('status', "Customer {$customer->name} ditambahkan.");
        }

        return response()->json(['ok' => true, 'customer' => $payload], 201);
    }
}
