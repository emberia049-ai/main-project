<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminGeneralSettingsLogoUpdater;
use Illuminate\Http\Request;

class GeneralSettingsLogoController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:general_settings']);
    }

    public function store(Request $request, AdminGeneralSettingsLogoUpdater $updater)
    {
        $request->validate([
            'target' => 'required|in:'.implode(',', array_keys(AdminGeneralSettingsLogoUpdater::TARGETS)),
            'logo' => 'required|file|image|max:5120',
        ]);

        $updater->storeLogo(
            (string) $request->input('target'),
            $request->file('logo'),
            (int) $request->user()->id,
        );

        return redirect()->route('general_setting.index');
    }

    public function clear(Request $request, AdminGeneralSettingsLogoUpdater $updater)
    {
        $request->validate([
            'target' => 'required|in:'.implode(',', array_keys(AdminGeneralSettingsLogoUpdater::TARGETS)),
        ]);

        $updater->clearLogo((string) $request->input('target'));

        return redirect()->route('general_setting.index');
    }
}