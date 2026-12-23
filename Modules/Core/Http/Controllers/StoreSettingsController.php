<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Http\Requests\StoreSettingsRequest;
use Modules\Core\Services\ExchangeRates;
use Modules\Core\Services\Notify;
use Modules\Core\Services\StoreSettings;

class StoreSettingsController
{
    public function __construct(private readonly StoreSettings $settings) {}

    public function edit(): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => Arr::except($this->settings->all(), ['logo_path', 'loyalty', 'ambassadors']),
            'modules' => config('modules'),
        ]);
    }

    public function update(StoreSettingsRequest $request, ExchangeRates $rates): RedirectResponse
    {
        $this->settings->update($request->values(), $request->file('logo'));

        $missing = $rates->refresh();

        $missing === []
            ? Notify::success('Settings saved.')
            : Notify::warning('Settings saved, but no automatic rate was found for '.implode(', ', $missing).'. Any earlier rate is kept. You can also type one.');

        return to_route('admin.settings.edit');
    }
}
