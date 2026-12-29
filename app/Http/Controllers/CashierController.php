<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\CashierRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function index(): View
    {
        return view('admin.cashiers.index', [
            'cashiers' => User::query()
                ->where('role', Role::Cashier)
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.cashiers.create', [
            'cashier' => new User,
        ]);
    }

    public function store(CashierRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();

        $cashier = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'role' => Role::Cashier,
            'is_active' => $request->boolean('is_active'),
            'must_change_password' => false,
        ]);

        $logger->log('cashier.created', $cashier, "Akun kasir {$cashier->name} dibuat", [
            'name' => $cashier->name,
            'username' => $cashier->username,
            'email' => $cashier->email,
            'is_active' => $cashier->is_active,
        ]);

        return redirect()
            ->route('admin.cashiers.index')
            ->with('status', 'Akun kasir berhasil dibuat.');
    }

    public function edit(User $cashier): View
    {
        $this->ensureCashier($cashier);

        return view('admin.cashiers.edit', [
            'cashier' => $cashier,
        ]);
    }

    public function update(CashierRequest $request, User $cashier, ActivityLogger $logger): RedirectResponse
    {
        $this->ensureCashier($cashier);

        $data = $request->validated();
        $passwordChanged = ! empty($data['password']);

        if (! $passwordChanged) {
            unset($data['password']);
        }

        $data['role'] = Role::Cashier;
        $data['is_active'] = $request->boolean('is_active');

        if ($passwordChanged) {
            $data['must_change_password'] = false;
        }

        $before = $cashier->only(['name', 'username', 'email', 'is_active']);
        $cashier->update($data);
        $after = $cashier->fresh()->only(['name', 'username', 'email', 'is_active']);
        $changes = [];

        foreach ($after as $field => $value) {
            if ((string) ($before[$field] ?? '') !== (string) ($value ?? '')) {
                $changes[$field] = ['old' => $before[$field] ?? null, 'new' => $value];
            }
        }

        if ($passwordChanged) {
            $changes['password'] = ['old' => '-', 'new' => 'Direset'];
        }

        $logger->log(
            $passwordChanged ? 'cashier.password_reset' : 'cashier.updated',
            $cashier,
            ($passwordChanged ? "Akun kasir {$cashier->name} diubah dan password direset" : "Akun kasir {$cashier->name} diubah"),
            [
                'name' => $cashier->name,
                'changes' => $changes,
            ]
        );

        return redirect()
            ->route('admin.cashiers.index')
            ->with('status', 'Akun kasir berhasil diperbarui.');
    }

    public function destroy(User $cashier, ActivityLogger $logger): RedirectResponse
    {
        $this->ensureCashier($cashier);

        $cashier->update(['is_active' => false]);

        $logger->log('cashier.deactivated', $cashier, "Akun kasir {$cashier->name} dinonaktifkan", [
            'name' => $cashier->name,
            'changes' => [
                'is_active' => ['old' => 'Aktif', 'new' => 'Nonaktif'],
            ],
        ]);

        return redirect()
            ->route('admin.cashiers.index')
            ->with('status', 'Akun kasir dinonaktifkan.');
    }

    private function ensureCashier(User $cashier): void
    {
        abort_unless($cashier->role === Role::Cashier, 404);
    }
}
