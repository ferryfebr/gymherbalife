<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureShiftOpen;
use App\Http\Middleware\PruneSystemDataIfDue;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();

            return $user === null ? route('login') : route($user->homeRouteName());
        });

        $middleware->alias([
            'role' => EnsureRole::class,
            'shift.open' => EnsureShiftOpen::class,
        ]);

        $middleware->web(append: [
            EnsureActiveUser::class,
            EnsurePasswordChanged::class,
            PruneSystemDataIfDue::class,
        ]);

        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
