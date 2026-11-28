<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();

        $authenticated = Auth::attempt(
            [
                'username' => $data['username'],
                'password' => $data['password'],
                'is_active' => true,
            ],
            $request->boolean('remember')
        );

        if (! $authenticated) {
            $logger->log('auth.login_failed', null, 'Login gagal', [
                'username' => $data['username'],
            ]);

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        RateLimiter::clear(Str::lower($data['username']).'|'.$request->ip());

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        $logger->log('auth.login', $user, 'Login berhasil');

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->route($user->homeRouteName());
    }

    public function destroy(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $logger->log('auth.logout', $user, 'Logout');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
