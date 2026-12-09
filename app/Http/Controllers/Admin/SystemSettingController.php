<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSystemSettingRequest;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SystemSettingController extends Controller
{
    public function update(UpdateSystemSettingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            foreach ($data['settings'] as $setting) {
                SystemSetting::put(
                    $setting['key'],
                    $setting['value'] !== null ? (string) $setting['value'] : null,
                    $setting['group'] ?? 'umum'
                );
            }
        });

        notify()->success()->title('Berhasil')->message('Pengaturan sistem berhasil disimpan.')->send();

        return back();
    }
}
