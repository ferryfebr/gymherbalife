<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CashierDashboardController;
use App\Http\Controllers\CustomerQuickController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberKtpController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TierController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'role:owner,cashier'])->group(function () {
    Route::get('/cashier/dashboard', [CashierDashboardController::class, 'index'])->name('cashier.dashboard');

    Route::get('/shift', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shift/open', [ShiftController::class, 'open'])->name('shifts.open');
    Route::post('/shift/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');

    Route::middleware('shift.open')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/customers', [PosController::class, 'searchCustomers'])->name('pos.customers.search');
        Route::post('/pos/customers', [CustomerQuickController::class, 'store'])->name('pos.customers.store');
        Route::get('/pos/items', [PosController::class, 'searchItems'])->name('pos.items.search');
        Route::post('/pos/checkout', [PosController::class, 'store'])
            ->middleware('throttle:checkout')
            ->name('pos.checkout');
    });
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])
        ->name('transactions.receipt');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])
        ->name('transactions.show');
    Route::post('/transactions/{transaction}/settle', [TransactionController::class, 'settle'])
        ->name('transactions.settle');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])
        ->name('password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->name('password.update');
});

Route::middleware(['auth', 'role:owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
        Route::get('/reports/top-products', [ReportController::class, 'topProducts'])->name('reports.top-products');
        Route::get('/reports/members', [ReportController::class, 'members'])->name('reports.members');
        Route::get('/finance', [FinancialController::class, 'index'])->name('finance.index');
        Route::post('/finance/cash', [FinancialController::class, 'store'])->name('finance.cash.store');
        Route::get('/shifts/export', [ShiftController::class, 'export'])->name('shifts.export');
        Route::get('/export/{type}', [ExportController::class, 'export'])
            ->whereIn('type', ['transactions', 'members', 'daily', 'top-products', 'activity-logs', 'stock'])
            ->middleware('throttle:exports')
            ->name('export');
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::post('/transactions/{transaction}/void', [TransactionController::class, 'void'])
            ->name('transactions.void');

        Route::get('/products/prices', [ProductController::class, 'prices'])->name('products.prices');
        Route::put('/products/prices', [ProductController::class, 'updatePrices'])->name('products.prices.update');
        Route::post('/products/{product}/stock', [ProductController::class, 'adjustStock'])->name('products.stock');
        Route::resource('products', ProductController::class)->except(['show']);
        Route::post('/menus/{menu}/stock', [MenuController::class, 'adjustStock'])->name('menus.stock');
        Route::resource('menus', MenuController::class)->except(['show']);
        Route::get('/stock', fn () => redirect()->route('admin.products.index'))->name('stock.index');

        Route::get('/members/{customer}/ktp', [MemberKtpController::class, 'show'])
            ->name('members.ktp');
        Route::put('/members/{customer}/discount', [MemberController::class, 'updateDiscount'])
            ->name('members.discount.update');
        Route::resource('members', MemberController::class)
            ->parameters(['members' => 'customer']);
        Route::resource('tiers', TierController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('cashiers', CashierController::class)->except(['show']);
    });
