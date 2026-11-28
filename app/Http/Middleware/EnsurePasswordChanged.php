<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user !== null
            && $user->must_change_password
            && ! $request->routeIs('password.change', 'password.update', 'logout')
        ) {
            return redirect()
                ->route('password.change')
                ->with('status', 'Silakan ganti password terlebih dahulu.');
        }

        return $next($request);
    }
}
