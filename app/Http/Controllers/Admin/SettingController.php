<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\LibrarySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => LibrarySetting::current(),
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $settings = LibrarySetting::current();
        $settings->update($request->validated());

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Kebijakan perpustakaan diperbarui.');
    }
}
