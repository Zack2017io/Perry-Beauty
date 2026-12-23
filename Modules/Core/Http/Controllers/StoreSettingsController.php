<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Http\Requests\StoreSettingsRequest;
use Modules\Core\Services\Notify;
use Modules\Core\Services\StoreSettings;

class StoreSettingsController
{
    public function __construct(private readonly StoreSettings $settings) {}

    public function edit(): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => Arr::except($this->settings->all(), 'logo_path'),
            'modules' => config('modules'),
        ]);
    }

    public function update(StoreSettingsRequest $request): RedirectResponse
    {
        $this->settings->update($request->safe()->except('logo'), $request->file('logo'));

        Notify::success('Settings saved.');

        return to_route('admin.settings.edit');
    }
}
