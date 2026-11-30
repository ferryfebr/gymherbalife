<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuickCustomerRequest;
use App\Models\Customer;
use App\Services\ActivityLogger;
use App\Services\KtpStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Throwable;

class CustomerQuickController extends Controller
{
    public function store(
        QuickCustomerRequest $request,
        KtpStorage $ktp,
        ActivityLogger $logger
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();
        $ktpPath = $request->hasFile('ktp_photo')
            ? $ktp->store($request->file('ktp_photo'))
            : null;

        try {
            $customer = Customer::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'ktp_photo_path' => $ktpPath,
                'notes' => null,
                'is_member' => false,
                'member_tier_id' => null,
                'opening_spend' => 0,
                'lifetime_spend' => 0,
                'member_since' => null,
                'created_by' => $request->user()->id,
            ]);
        } catch (Throwable $exception) {
            if ($ktpPath !== null) {
                $ktp->delete($ktpPath);
            }

            throw $exception;
        }

        $logger->log('customer.created', $customer, 'Customer dibuat dari POS');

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
