<?php

namespace App\Http\Controllers;

use App\Enums\TierQualificationBasis;
use App\Http\Requests\TierRequest;
use App\Models\MemberTier;
use App\Models\MemberTierHistory;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TierController extends Controller
{
    public function index(): View
    {
        return view('admin.tiers.index', [
            'tiers' => MemberTier::query()
                ->withCount(['customers as members_count'])
                ->orderBy('level')
                ->get(),
            'bases' => TierQualificationBasis::cases(),
        ]);
    }

    public function store(TierRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $tier = MemberTier::create($data);

        $logger->log('tier.created', $tier, 'Tier member dibuat');

        return redirect()
            ->route('admin.tiers.index')
            ->with('status', "Tier {$tier->name} berhasil dibuat.");
    }

    public function update(
        TierRequest $request,
        MemberTier $tier,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $before = $tier->only(['name', 'level', 'min_spend', 'min_points', 'qualification_basis', 'discount_percent', 'is_active']);
        $tier->update($data);

        $logger->log('tier.updated', $tier, 'Tier member diubah', [
            'before' => $before,
            'after' => $tier->fresh()->only(['name', 'level', 'min_spend', 'min_points', 'qualification_basis', 'discount_percent', 'is_active']),
        ]);

        return redirect()
            ->route('admin.tiers.index')
            ->with('status', "Tier {$tier->name} berhasil diperbarui.");
    }

    public function destroy(MemberTier $tier, ActivityLogger $logger): RedirectResponse
    {
        if ($tier->customers()->exists()) {
            return redirect()
                ->route('admin.tiers.index')
                ->with('error', 'Tier masih memiliki member. Pindahkan member terlebih dahulu.');
        }

        $hasHistory = MemberTierHistory::query()
            ->where('from_tier_id', $tier->id)
            ->orWhere('to_tier_id', $tier->id)
            ->exists();

        if ($hasHistory) {
            return redirect()
                ->route('admin.tiers.index')
                ->with('error', 'Tier memiliki riwayat perubahan. Nonaktifkan tier ini.');
        }

        $name = $tier->name;
        $tier->delete();

        $logger->log('tier.deleted', null, 'Tier member dihapus', ['name' => $name]);

        return redirect()
            ->route('admin.tiers.index')
            ->with('status', "Tier {$name} berhasil dihapus.");
    }
}
