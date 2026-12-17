<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Setting;
use App\Support\AuditLogger;
use App\Support\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $groups = Setting::orderBy('group')->orderBy('id')->get()->groupBy('group');

        return view('core.settings.index', compact('groups'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        $changes = [];

        foreach ($data['settings'] as $key => $value) {
            $setting = Setting::where('key', $key)->first();
            if (! $setting) {
                continue;
            }

            $clean = is_string($value) ? trim($value) : (string) $value;
            if ($setting->value !== $clean) {
                $changes[$key] = ['old' => $setting->value, 'new' => $clean];
                $setting->update(['value' => $clean]);
            }
        }

        SettingsRepository::clearCache();

        if (! empty($changes)) {
            AuditLogger::log('core', 'settings.updated', null, null, $changes);
        }

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
