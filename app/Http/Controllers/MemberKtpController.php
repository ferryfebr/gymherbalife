<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MemberKtpController extends Controller
{
    public function show(Customer $customer, ActivityLogger $logger): Response
    {
        $path = $customer->ktp_photo_path;

        abort_if($path === null, 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        $logger->log('customer.ktp_viewed', $customer, "Foto KTP {$customer->name} dilihat", [
            'name' => $customer->name,
        ]);

        return response()->file($disk->path($path), [
            'Content-Type' => $disk->mimeType($path) ?: 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
