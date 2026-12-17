<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use Illuminate\View\View;

class CashierDashboardController extends Controller
{
    public function index(ReportingService $reporting): View
    {
        $today = today();
        $date = $today->toDateString();

        $metrics = $reporting->dashboard($date, $date);
        $payments = $reporting->paymentBreakdown($date, $date);
        $paidTotal = collect($payments)->sum('total');
        $paidCount = collect($payments)->sum('count');
        $products = $reporting->topProducts($date, $date, 100);

        return view('cashier.dashboard', [
            'today' => $today,
            'metrics' => $metrics,
            'payments' => $payments,
            'paidTotal' => $paidTotal,
            'paidCount' => $paidCount,
            'averagePaid' => $paidCount > 0 ? intdiv($paidTotal, $paidCount) : 0,
            'products' => $products,
        ]);
    }
}
