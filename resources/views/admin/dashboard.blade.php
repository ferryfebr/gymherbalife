@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-600">
                Selamat datang, {{ auth()->user()->name }}. Ringkasan omzet akan tersedia pada Fase 7.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <a href="{{ route('admin.settings.edit') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-emerald-300">
                <p class="text-sm font-semibold text-slate-900">Pengaturan</p>
                <p class="mt-1 text-sm text-slate-600">Atur aturan gym, spend, stok, KTP, dan struk.</p>
            </a>

            <a href="{{ route('admin.cashiers.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-emerald-300">
                <p class="text-sm font-semibold text-slate-900">Akun Kasir</p>
                <p class="mt-1 text-sm text-slate-600">Buat kasir, nonaktifkan, atau reset password.</p>
            </a>

            <a href="{{ route('admin.logs.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-emerald-300">
                <p class="text-sm font-semibold text-slate-900">Log Aktivitas</p>
                <p class="mt-1 text-sm text-slate-600">Pantau login, perubahan setting, dan aktivitas akun.</p>
            </a>
        </div>
    </div>
@endsection
