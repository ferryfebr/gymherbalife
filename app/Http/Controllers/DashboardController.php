<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use App\Services\SettingService;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportingService $reporting, SettingService $settings): View
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:today,yesterday,week,month,last_month'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        [$from, $to, $preset] = DateRange::resolve(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['preset'] ?? null,
            'today'
        );

        $lowStockThreshold = $settings->integer('low_stock_threshold');

        return view('admin.dashboard', [
            'metrics' => $reporting->dashboard($from, $to, $lowStockThreshold),
            'lowStockThreshold' => $lowStockThreshold,
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
        ]);
    }
}
