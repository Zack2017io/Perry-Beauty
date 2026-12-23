<?php

namespace Modules\Payments\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Payments\Http\Requests\PaymentSettingsRequest;
use Modules\Payments\Services\PaymentSettings;

class PaymentSettingsController
{
    public function __construct(private readonly PaymentSettings $settings) {}

    public function edit(): Response
    {
        return Inertia::render('admin/Payments', [
            'isOn' => $this->settings->isOn(),
            'isOpen' => $this->settings->isOpen(),
            'collectsTax' => $this->settings->collectsTax(),
            'problem' => $this->settings->problem(),
            'keyHint' => $this->settings->keyHint(),
        ]);
    }

    public function update(PaymentSettingsRequest $request): RedirectResponse
    {
        $this->settings->save($request->boolean('is_on'), $request->validated('secret_key'), $request->boolean('collects_tax'));
        Notify::success('Payment settings saved.');

        return to_route('admin.payments.edit');
    }
}
