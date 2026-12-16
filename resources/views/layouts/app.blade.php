<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', config('app.name'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-canvas text-ink antialiased" x-data="{ logoutOpen: false }">
        @auth
            @if (auth()->user()->isOwner())
                @php
                    $primaryNav = [
                        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'match' => ['admin.dashboard'], 'icon' => 'dashboard'],
                        ['label' => 'Kasir', 'route' => 'pos.index', 'match' => ['pos.*'], 'icon' => 'pos'],
                        ['label' => 'Transaksi', 'route' => 'transactions.index', 'match' => ['transactions.*'], 'icon' => 'transactions'],
                        ['label' => 'Member', 'route' => 'admin.members.index', 'match' => ['admin.members.*'], 'icon' => 'member'],
                    ];
                    $secondaryNav = [
                        ['label' => 'Produk', 'route' => 'admin.products.index', 'match' => ['admin.products.*', 'admin.stock.*'], 'icon' => 'products'],
                        ['label' => 'Menu', 'route' => 'admin.menus.index', 'match' => ['admin.menus.*'], 'icon' => 'menu'],
                        ['label' => 'Shift', 'route' => 'shifts.index', 'match' => ['shifts.*'], 'icon' => 'clock'],
                        ['label' => 'Laporan', 'route' => 'admin.reports.index', 'match' => ['admin.reports.*'], 'icon' => 'reports'],
                        ['label' => 'Keuangan', 'route' => 'admin.finance.index', 'match' => ['admin.finance.*'], 'icon' => 'wallet'],
                        ['label' => 'Log', 'route' => 'admin.logs.index', 'match' => ['admin.logs.*'], 'icon' => 'logs'],
                        ['label' => 'Akun kasir', 'route' => 'admin.cashiers.index', 'match' => ['admin.cashiers.*'], 'icon' => 'cashiers'],
                        ['label' => 'Pengaturan', 'route' => 'admin.settings.edit', 'match' => ['admin.settings.*', 'admin.tiers.*'], 'icon' => 'settings'],
                    ];
                    $navItems = array_merge($primaryNav, $secondaryNav);
                @endphp

                <div x-data="{ moreOpen: false }" class="min-h-screen">
                    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-line bg-surface px-4 py-3 lg:hidden">
                        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700">HF</span>
                            <span class="truncate text-sm font-semibold">{{ config('app.name') }}</span>
                        </a>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('shifts.index') }}" class="btn-secondary px-3">Shift</a>
                            <button type="button" x-on:click="logoutOpen = true" class="btn-secondary px-3" aria-label="Keluar">Keluar</button>
                        </div>
                    </header>

                    <aside class="hidden border-r border-line bg-surface lg:fixed lg:inset-y-0 lg:flex lg:w-[232px] lg:flex-col">
                        <div class="flex items-center gap-3 border-b border-line px-4 py-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-sm font-bold text-brand-700">HF</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold">{{ config('app.name') }}</p>
                                <p class="text-[12px] text-ink-faint">Point of Sale</p>
                            </div>
                        </div>

                        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
                            @foreach ($navItems as $item)
                                @php $isActive = request()->routeIs(...$item['match']); @endphp
                                <a href="{{ route($item['route']) }}"
                                    class="flex items-center gap-3 rounded-lg border px-3 py-2.5 {{ $isActive ? 'border-brand-200 bg-brand-50 font-semibold text-brand-700' : 'border-transparent text-ink-muted hover:border-line hover:bg-brand-50/70 hover:text-ink' }}">
                                    <x-icon :name="$item['icon']" class="size-5" />
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </nav>

                        <div class="border-t border-line px-4 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">
                                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-ink-faint">{{ auth()->user()->role->label() }}</p>
                                    </div>
                                </div>
                                <button type="button" x-on:click="logoutOpen = true" class="text-ink-faint hover:text-brand-700" aria-label="Keluar">
                                    <x-icon name="logout" class="size-5" />
                                </button>
                            </div>
                        </div>
                    </aside>

                    <div class="lg:pl-[232px]">
                        <header class="hidden items-center justify-between gap-3 border-b border-line bg-surface px-6 py-4 lg:flex">
                            <h2 class="text-lg font-semibold text-ink">
                                @hasSection('header_heading')
                                    @yield('header_heading')
                                @else
                                    {{ now()->translatedFormat('d F Y') }}
                                @endif
                            </h2>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('shifts.index') }}" class="btn-secondary px-3">Shift</a>
                                <div class="text-right">
                                    <p class="text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-ink-faint">{{ auth()->user()->role->label() }}</p>
                                </div>
                            </div>
                        </header>

                        <main class="mx-auto w-full max-w-[1200px] px-4 py-5 pb-24 lg:px-8 lg:py-7 lg:pb-8">
                            @include('layouts._flash')
                            @yield('content')
                        </main>
                    </div>

                    <div x-show="moreOpen" x-cloak class="fixed inset-0 z-40 bg-ink/40 lg:hidden" x-on:click.self="moreOpen = false">
                        <div class="absolute inset-x-0 bottom-0 rounded-t-2xl border-t border-line bg-surface p-4 pb-24">
                            <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-line"></div>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($secondaryNav as $item)
                                    <a href="{{ route($item['route']) }}"
                                        class="flex items-center gap-3 rounded-lg border border-line px-3 py-3 text-sm {{ request()->routeIs(...$item['match']) ? 'bg-brand-50 font-semibold text-brand-700' : 'text-ink-muted' }}">
                                        <x-icon :name="$item['icon']" class="size-5" />
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface px-2 pb-[env(safe-area-inset-bottom)] lg:hidden">
                        <div class="mx-auto grid max-w-lg grid-cols-5">
                            @foreach ($primaryNav as $item)
                                <a href="{{ route($item['route']) }}"
                                    class="flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] {{ request()->routeIs(...$item['match']) ? 'font-semibold text-brand-700' : 'text-ink-faint' }}">
                                    <x-icon :name="$item['icon']" class="size-5" />
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                            <button type="button" x-on:click="moreOpen = true"
                                class="flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] text-ink-faint">
                                <x-icon name="menu" class="size-5" />
                                <span>Lainnya</span>
                            </button>
                        </div>
                    </nav>
                </div>
            @else
                <div class="min-h-screen">
                    <header class="sticky top-0 z-30 border-b border-line bg-surface">
                        <div class="mx-auto flex max-w-[1200px] items-center justify-between gap-3 px-4 py-3">
                            <a href="{{ route('home') }}" class="flex items-center gap-2">
                                <span class="flex size-9 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700">HF</span>
                                <span class="truncate text-sm font-semibold">{{ config('app.name') }}</span>
                            </a>
                            <div class="flex items-center gap-2">
                                <span class="hidden text-sm text-ink-muted sm:inline">{{ auth()->user()->name }}</span>
                                <a href="{{ route('shifts.index') }}" class="btn-secondary px-3">Shift</a>
                                <button type="button" x-on:click="logoutOpen = true" class="btn-secondary px-3">Keluar</button>
                            </div>
                        </div>

                        <nav class="mx-auto flex max-w-[1200px] gap-5 px-4 text-sm font-medium">
                            <a href="{{ route('pos.index') }}"
                                class="border-b-2 pb-2 {{ request()->routeIs('pos.*') ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent text-ink-muted' }}">
                                Kasir
                            </a>
                            <a href="{{ route('transactions.index') }}"
                                class="border-b-2 pb-2 {{ request()->routeIs('transactions.*') ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent text-ink-muted' }}">
                                Transaksi
                            </a>
                        </nav>
                    </header>

                    <main class="mx-auto w-full max-w-[1200px] px-4 py-5 lg:py-6">
                        @include('layouts._flash')
                        @yield('content')
                    </main>
                </div>
            @endif

            <div x-show="logoutOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/50 p-4"
                x-on:click.self="logoutOpen = false" x-on:keydown.escape.window="logoutOpen = false">
                <div class="w-full max-w-sm rounded-xl border border-line bg-surface p-5 shadow-card">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-danger/10 text-danger">
                            <x-icon name="logout" class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold text-ink">Keluar dari akun?</h2>
                            <p class="mt-1 text-sm text-ink-muted">Anda akan keluar dari sesi ini dan perlu masuk kembali untuk melanjutkan.</p>
                        </div>
                    </div>

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" x-on:click="logoutOpen = false" class="btn-secondary">Batal</button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn-danger">Ya, keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="min-h-screen">
                <header class="border-b border-line bg-surface">
                    <div class="mx-auto flex max-w-[1200px] items-center justify-between px-4 py-3">
                        <a href="{{ route('home') }}" class="flex items-center gap-2 text-base font-semibold">
                            <span class="flex size-9 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700">HF</span>
                            {{ config('app.name') }}
                        </a>
                        <a href="{{ route('login') }}" class="text-sm font-medium text-brand-700">Masuk</a>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-[1200px] px-4 py-6">
                    @include('layouts._flash')
                    @yield('content')
                </main>
            </div>
        @endauth
    </body>
</html>
