<?php

namespace App\Http\Controllers;

use App\Enums\TierChangeReason;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\MemberTier;
use App\Models\MemberTierHistory;
use App\Services\ActivityLogger;
use App\Services\KtpStorage;
use App\Services\PhoneNormalizer;
use App\Services\SettingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'integer', 'exists:member_tiers,id'],
        ]);

        $phones = app(PhoneNormalizer::class);
        $term = trim((string) ($filters['q'] ?? ''));

        $members = Customer::query()
            ->with('memberTier')
            ->withSum(['transactions as unpaid_total' => fn (Builder $query) => $query
                ->where('status', 'completed')
                ->where('payment_status', 'unpaid')], 'grand_total')
            ->when($filters['tier'] ?? null, fn (Builder $query, $value) => $query
                ->where('member_tier_id', $value))
            ->when($term !== '', function (Builder $query) use ($term, $phones) {
                if (preg_match('/^[0-9+\-\s()]+$/', $term) === 1) {
                    $normalized = $phones->normalize($term);

                    if ($phones->isValid($normalized)) {
                        $query->where('phone', 'like', "%{$normalized}%");

                        return;
                    }
                }

                $query->search($term);
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.members.index', [
            'members' => $members,
            'filters' => $filters,
            'tiers' => MemberTier::query()
                ->withCount(['customers as members_count'])
                ->orderBy('level')
                ->get(),
            'allCount' => Customer::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.members.create', [
            'customer' => new Customer,
            'tiers' => MemberTier::query()->orderBy('level')->get(),
        ]);
    }

    public function store(
        CustomerRequest $request,
        KtpStorage $ktp,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $ktpPath = $request->hasFile('ktp_photo')
            ? $ktp->store($request->file('ktp_photo'))
            : null;

        try {
            $customer = DB::transaction(function () use ($data, $ktpPath, $request, $logger) {
                $tierId = isset($data['member_tier_id']) ? (int) $data['member_tier_id'] : null;
                $tier = $tierId === null ? null : MemberTier::query()->findOrFail($tierId);
                $openingSpend = (int) ($data['opening_spend'] ?? 0);

                $customer = Customer::create([
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'ktp_photo_path' => $ktpPath,
                    'notes' => $data['notes'] ?? null,
                    'is_member' => $tier !== null,
                    'member_tier_id' => $tier?->id,
                    'opening_spend' => $openingSpend,
                    'lifetime_spend' => $openingSpend,
                    'member_since' => $tier === null ? null : today(),
                    'created_by' => $request->user()->id,
                ]);

                if ($tier !== null) {
                    MemberTierHistory::create([
                        'customer_id' => $customer->id,
                        'from_tier_id' => null,
                        'to_tier_id' => $tier->id,
                        'reason' => TierChangeReason::Import,
                        'changed_by' => $request->user()->id,
                        'created_at' => now(),
                    ]);
                }

                $logger->log('customer.created', $customer, "Customer {$customer->name} dibuat", [
                    'name' => $customer->name,
                    'phone' => $customer->phoneDisplay(),
                    'diskon' => $tier?->discountLabel() ?? 'Tanpa diskon',
                ]);

                return $customer;
            });
        } catch (Throwable $exception) {
            if ($ktpPath !== null) {
                $ktp->delete($ktpPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.members.show', $customer)
            ->with('status', "Customer {$customer->name} berhasil dibuat.");
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'memberTier',
            'creator',
            'tierHistories.fromTier',
            'tierHistories.toTier',
            'tierHistories.changedBy',
        ]);

        return view('admin.members.show', [
            'customer' => $customer,
            'tiers' => MemberTier::query()->orderBy('level')->get(),
            'transactions' => $customer->transactions()->latest('paid_at')->latest('id')->limit(20)->get(),
            'unpaidTotal' => (int) $customer->transactions()
                ->where('status', 'completed')
                ->where('payment_status', 'unpaid')
                ->sum('grand_total'),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('admin.members.edit', [
            'customer' => $customer,
            'tiers' => MemberTier::query()->orderBy('level')->get(),
        ]);
    }

    public function update(
        CustomerRequest $request,
        Customer $customer,
        KtpStorage $ktp,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $newKtpPath = $request->hasFile('ktp_photo')
            ? $ktp->store($request->file('ktp_photo'))
            : null;
        $oldKtpPath = $customer->ktp_photo_path;

        try {
            DB::transaction(function () use ($data, $customer, $newKtpPath, $oldKtpPath, $request, $logger) {
                $before = [
                    'name' => $customer->name,
                    'phone' => $customer->phoneDisplay(),
                    'notes' => $customer->notes,
                ];
                $currentTierId = $customer->member_tier_id;
                $oldTierLabel = $customer->is_member
                    ? ($customer->memberTier?->discountLabel() ?? 'Tanpa diskon')
                    : 'Tanpa diskon';
                $requestedTierId = isset($data['member_tier_id']) ? (int) $data['member_tier_id'] : null;

                if ($requestedTierId === null && $customer->is_member) {
                    $tierId = $currentTierId;
                } else {
                    $tierId = $requestedTierId;
                }

                $tier = $tierId === null ? null : MemberTier::query()->findOrFail($tierId);

                $customer->update([
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'ktp_photo_path' => $newKtpPath ?? $oldKtpPath,
                    'notes' => $data['notes'] ?? null,
                    'is_member' => $tier !== null,
                    'member_tier_id' => $tier?->id,
                    'member_since' => $tier === null
                        ? null
                        : ($customer->member_since ?? today()),
                ]);

                $changes = [];

                foreach ([
                    'name' => 'Nama',
                    'phone' => 'Nomor HP',
                    'notes' => 'Catatan',
                ] as $field => $label) {
                    $oldValue = (string) ($before[$field] ?? '');
                    $newValue = (string) ($field === 'phone' ? $customer->phoneDisplay() : ($customer->{$field} ?? ''));

                    if ($oldValue !== $newValue) {
                        $changes[$field] = ['old' => $oldValue !== '' ? $oldValue : '-', 'new' => $newValue !== '' ? $newValue : '-'];
                    }
                }

                $newTierLabel = $tier?->discountLabel() ?? 'Tanpa diskon';

                if ($oldTierLabel !== $newTierLabel) {
                    $changes['diskon'] = ['old' => $oldTierLabel, 'new' => $newTierLabel];
                }

                if ($newKtpPath !== null) {
                    $changes['foto_ktp'] = ['old' => $oldKtpPath !== null ? 'Ada' : 'Belum ada', 'new' => 'Diperbarui'];
                }

                if ($tier !== null && $currentTierId !== $tier->id) {
                    MemberTierHistory::create([
                        'customer_id' => $customer->id,
                        'from_tier_id' => $currentTierId,
                        'to_tier_id' => $tier->id,
                        'reason' => TierChangeReason::Manual,
                        'changed_by' => $request->user()->id,
                        'created_at' => now(),
                    ]);
                }

                $logger->log('customer.updated', $customer, "Customer {$customer->name} diubah", [
                    'name' => $customer->name,
                    'changes' => $changes,
                ]);
            });
        } catch (Throwable $exception) {
            if ($newKtpPath !== null) {
                $ktp->delete($newKtpPath);
            }

            throw $exception;
        }

        if ($newKtpPath !== null && $oldKtpPath !== null && $oldKtpPath !== $newKtpPath) {
            $ktp->delete($oldKtpPath);
        }

        return redirect()
            ->route('admin.members.show', $customer)
            ->with('status', 'Data customer berhasil diperbarui.');
    }

    public function updateDiscount(
        Request $request,
        Customer $customer,
        SettingService $settings,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validate([
            'member_tier_id' => ['nullable', 'integer', 'exists:member_tiers,id'],
        ]);

        $tierId = isset($data['member_tier_id']) ? (int) $data['member_tier_id'] : null;
        $tier = $tierId === null ? null : MemberTier::query()->findOrFail($tierId);

        if ($tier !== null && $settings->boolean('ktp_required') && $customer->ktp_photo_path === null) {
            return redirect()
                ->route('admin.members.show', $customer)
                ->with('error', 'Unggah foto KTP terlebih dahulu sebelum memberi diskon member.');
        }

        $oldTierId = $customer->member_tier_id;
        $oldTierLabel = $customer->is_member
            ? ($customer->memberTier?->discountLabel() ?? 'Tanpa diskon')
            : 'Tanpa diskon';
        $newTierLabel = $tier?->discountLabel() ?? 'Tanpa diskon';

        DB::transaction(function () use ($customer, $tier, $oldTierId, $request, $logger, $oldTierLabel, $newTierLabel) {
            $customer->update([
                'is_member' => $tier !== null,
                'member_tier_id' => $tier?->id,
                'member_since' => $tier === null ? null : ($customer->member_since ?? today()),
            ]);

            if ($tier !== null && $oldTierId !== $tier->id) {
                MemberTierHistory::create([
                    'customer_id' => $customer->id,
                    'from_tier_id' => $oldTierId,
                    'to_tier_id' => $tier->id,
                    'reason' => TierChangeReason::Manual,
                    'changed_by' => $request->user()->id,
                    'created_at' => now(),
                ]);
            }

            $logger->log('customer.updated', $customer, "Diskon member {$customer->name} diubah", [
                'name' => $customer->name,
                'changes' => [
                    'diskon' => ['old' => $oldTierLabel, 'new' => $newTierLabel],
                ],
            ]);
        });

        return redirect()
            ->route('admin.members.show', $customer)
            ->with('status', $tier === null
                ? 'Diskon member dihapus.'
                : "Diskon member berhasil diatur ke {$tier->discountLabel()}.");
    }

    public function destroy(
        Customer $customer,
        KtpStorage $ktp,
        ActivityLogger $logger
    ): RedirectResponse {
        if ($this->hasTransactions($customer)) {
            return redirect()
                ->route('admin.members.show', $customer)
                ->with('error', 'Customer memiliki transaksi. Data tidak dapat dihapus.');
        }

        $name = $customer->name;
        $ktp->delete($customer->ktp_photo_path);
        $customer->delete();

        $logger->log('customer.deleted', null, "Customer {$name} dihapus", ['name' => $name]);

        return redirect()
            ->route('admin.members.index')
            ->with('status', "Customer {$name} berhasil dihapus.");
    }

    private function hasTransactions(Customer $customer): bool
    {
        return Schema::hasTable('transactions')
            && DB::table('transactions')->where('customer_id', $customer->id)->exists();
    }
}
