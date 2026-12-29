<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Services\ActivityLogger;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(SettingService $settings): View
    {
        return view('admin.settings.edit', [
            'values' => $settings->all(),
        ]);
    }

    public function update(
        SettingRequest $request,
        SettingService $settings,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();

        $data['gym_bonus_requires_product'] = $request->boolean('gym_bonus_requires_product') ? '1' : '0';
        $data['spend_includes_menu'] = $request->boolean('spend_includes_menu') ? '1' : '0';
        $data['ktp_required'] = $request->boolean('ktp_required') ? '1' : '0';

        $changes = [];

        DB::transaction(function () use ($data, $settings, $request, &$changes): void {
            foreach (SettingService::EDITABLE_KEYS as $key) {
                $old = (string) $settings->get($key);
                $new = array_key_exists($key, $data)
                    ? (string) ($data[$key] ?? '')
                    : $old;

                if ($old !== $new) {
                    $changes[$key] = ['old' => $old, 'new' => $new];
                }

                if (array_key_exists($key, $data)) {
                    $settings->set($key, $new, $request->user()->id);
                }
            }
        });

        if ($changes !== []) {
            $logger->log('settings.updated', null, 'Pengaturan diperbarui', [
                'changes' => $changes,
            ]);
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan berhasil disimpan.');
    }
}
