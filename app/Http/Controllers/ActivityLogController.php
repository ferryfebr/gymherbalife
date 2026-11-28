<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = ActivityLog::query()
            ->with('user:id,name,username')
            ->when($filters['date_from'] ?? null, fn ($query, $value) => $query
                ->where('created_at', '>=', Carbon::parse($value)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn ($query, $value) => $query
                ->where('created_at', '<=', Carbon::parse($value)->endOfDay()))
            ->when($filters['user_id'] ?? null, fn ($query, $value) => $query
                ->where('user_id', $value))
            ->when($filters['action'] ?? null, fn ($query, $value) => $query
                ->where('action', $value))
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin.logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'username']),
            'actions' => ActivityLog::query()
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
        ]);
    }
}
