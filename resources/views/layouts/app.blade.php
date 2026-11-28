<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased">
        <div x-data="{ navOpen: false }" class="flex min-h-screen flex-col">
            <header class="border-b border-slate-200 bg-white">
                <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-4 py-3">
                    <a href="{{ url('/') }}" class="truncate text-base font-semibold sm:text-lg">
                        {{ config('app.name') }}
                    </a>

                    <div class="hidden items-center gap-4 text-sm font-medium text-slate-600 sm:flex">
                        @auth
                            @if (auth()->user()->isOwner())
                                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
                                <a href="{{ route('admin.settings.edit') }}" class="hover:text-slate-900">Pengaturan</a>
                                <a href="{{ route('admin.cashiers.index') }}" class="hover:text-slate-900">Kasir</a>
                                <a href="{{ route('admin.logs.index') }}" class="hover:text-slate-900">Log</a>
                            @else
                                <a href="{{ route('pos.index') }}" class="hover:text-slate-900">POS</a>
                            @endif

                            <span class="text-slate-300">|</span>
                            <span class="text-xs text-slate-500">
                                {{ auth()->user()->name }} ({{ auth()->user()->role->label() }})
                            </span>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="font-medium text-rose-600 hover:text-rose-700">
                                    Keluar
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="hover:text-slate-900">Masuk</a>
                        @endauth
                    </div>

                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 sm:hidden"
                        x-on:click="navOpen = !navOpen"
                        x-bind:aria-expanded="navOpen"
                        aria-controls="main-nav-mobile"
                    >
                        Menu
                    </button>
                </div>

                <nav
                    id="main-nav-mobile"
                    class="space-y-1 border-t border-slate-200 px-4 py-3 text-sm font-medium text-slate-600 sm:hidden"
                    x-show="navOpen"
                    x-cloak
                >
                    @auth
                        @if (auth()->user()->isOwner())
                            <a href="{{ route('admin.dashboard') }}" class="block py-1 hover:text-slate-900">Dashboard</a>
                            <a href="{{ route('admin.settings.edit') }}" class="block py-1 hover:text-slate-900">Pengaturan</a>
                            <a href="{{ route('admin.cashiers.index') }}" class="block py-1 hover:text-slate-900">Kasir</a>
                            <a href="{{ route('admin.logs.index') }}" class="block py-1 hover:text-slate-900">Log</a>
                        @else
                            <a href="{{ route('pos.index') }}" class="block py-1 hover:text-slate-900">POS</a>
                        @endif

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-xs text-slate-500">
                                {{ auth()->user()->name }} ({{ auth()->user()->role->label() }})
                            </span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="font-medium text-rose-600">Keluar</button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="block py-1 hover:text-slate-900">Masuk</a>
                    @endauth
                </nav>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">Periksa kembali isian Anda:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200 bg-white">
                <div class="mx-auto w-full max-w-6xl px-4 py-4 text-xs text-slate-500">
                    &copy; {{ date('Y') }} {{ config('app.name') }}
                </div>
            </footer>
        </div>
    </body>
</html>
