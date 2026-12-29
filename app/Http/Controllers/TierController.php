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
        $data['level'] = $data['level'] ?? ((int) MemberTier::query()->max('level') + 1);
        $data['name'] = MemberTier::labelForPercent((float) $data['discount_percent']);
        $data['is_active'] = $request->boolean('is_active');

        $tier = MemberTier::create($data);

        $logger->log('tier.created', $tier, "{$tier->discountLabel()} ditambahkan", [
            'name' => $tier->discountLabel(),
            'min_spend' => $tier->min_spend,
            'min_points' => $tier->min_points,
            'qualification_basis' => $tier->qualification_basis->value,
            'is_active' => $tier->is_active,
        ]);

        return redirect()
            ->route('admin.tiers.index')
            ->with('status', "{$tier->discountLabel()} berhasil ditambahkan.");
    }

    public function update(
        TierRequest $request,
        MemberTier $tier,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $data['level'] = $data['level'] ?? $tier->level;
        $data['name'] = MemberTier::labelForPercent((float) $data['discount_percent']);
        $data['is_active'] = $request->boolean('is_active');

        $before = $tier->only(['name', 'level', 'min_spend', 'min_points', 'qualification_basis', 'discount_percent', 'is_active']);
        $tier->update($data);

        $after = $tier->fresh()->only(['name', 'level', 'min_spend', 'min_points', 'qualification_basis', 'discount_percent', 'is_active']);

        $logger->log('tier.updated', $tier, "{$tier->discountLabel()} diubah", [
            'before' => $before,
            'after' => $after,
        ]);

        return redirect()
            ->route('admin.tiers.index')
            ->with('status', "{$tier->discountLabel()} berhasil diperbarui.");
    }

    public function destroy(MemberTier $tier, ActivityLogger $logger): RedirectResponse
    {
        if ($tier->customers()->exists()) {
            return redirect()
                ->route('admin.tiers.index')
                ->with('error', 'Diskon ini masih dipakai member. Pindahkan member terlebih dahulu.');
        }

        $hasHistory = MemberTierHistory::query()
            ->where('from_tier_id', $tier->id)
            ->orWhere('to_tier_id', $tier->id)
            ->exists();

        if ($hasHistory) {
            return redirect()
                ->route('admin.tiers.index')
                ->with('error', 'Diskon ini memiliki riwayat perubahan. Nonaktifkan saja.');
        }

        $label = $tier->discountLabel();
        $tier->delete();

        $logger->log('tier.deleted', null, "{$label} dihapus", ['name' => $label]);

        return redirect()
            ->route('admin.tiers.index')
            ->with('status', "{$label} berhasil dihapus.");
    }
}
