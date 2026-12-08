<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\FormFields;
use App\Support\SettingGroups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Site settings, Founder and Donation info pages (one form per group, see App\Support\SettingGroups). */
class SettingController extends Controller
{
    public function edit(string $group)
    {
        abort_unless(SettingGroups::exists($group), 404);

        return view('admin.settings.edit', [
            'group'  => $group,
            'page'   => SettingGroups::get($group),
            'values' => Setting::group($group),
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        abort_unless(SettingGroups::exists($group), 404);
        $fields = SettingGroups::fields($group);

        $request->validate(FormFields::rules($fields), [], FormFields::attributes($fields));

        Setting::put($group, FormFields::data($fields, $request, Setting::group($group), 'settings'));

        return redirect()->route('admin.settings.edit', $group)->with('success', SettingGroups::get($group)['title'] . ' saved.');
    }
}
