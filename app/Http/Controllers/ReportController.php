<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\MemberTier;
use App\Services\ReportingService;
use App\Support\DateRange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.reports.daily');
    }

    public function daily(Request $request, ReportingService $reporting): View
    {
        [$from, $to, $preset] = $this->range($request);

        return view('admin.reports.daily', [
            'summary' => $reporting->salesSummary($from, $to),
            'transactions' => $reporting->salesInvoices($from, $to)
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString(),
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
        ]);
    }

    public function topProducts(Request $request, ReportingService $reporting): View
    {
        [$from, $to, $preset] = $this->range($request);

        return view('admin.reports.top-products', [
            'rows' => $reporting->topProducts($from, $to, 50),
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
        ]);
    }

    public function members(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'integer', 'exists:member_tiers,id'],
        ]);

        $term = trim((string) ($filters['q'] ?? ''));

        $members = Customer::query()
            ->with('memberTier')
            ->when($filters['tier'] ?? null, fn ($query, $value) => $query->where('member_tier_id', $value))
            ->when($term !== '', fn ($query) => $query->search($term))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.reports.members', [
            'members' => $members,
            'filters' => $filters,
            'tiers' => MemberTier::query()->orderBy('level')->get(),
        ]);
    }

    /**
     * @return array{0: string, 1: string, 2: string|null}
     */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:today,yesterday,week,month,last_month'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return DateRange::resolve(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['preset'] ?? null,
            'month'
        );
    }
}
