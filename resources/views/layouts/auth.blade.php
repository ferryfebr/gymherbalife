<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', config('app.name'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-canvas text-ink antialiased">
        <main class="flex min-h-screen items-center justify-center px-4 py-8">
            <div class="w-full max-w-[380px]">
                @include('layouts._flash')
                @yield('content')
            </div>
        </main>
    </body>
</html>
