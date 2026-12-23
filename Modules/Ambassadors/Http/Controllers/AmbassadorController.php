<?php

namespace Modules\Ambassadors\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ambassadors\Enums\AmbassadorStatus;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Models\AmbassadorAsset;
use Modules\Ambassadors\Services\AmbassadorPresenter;
use Modules\Ambassadors\Services\AmbassadorProgram;
use Modules\Ambassadors\Services\Ambassadors;
use Modules\Core\Services\Notify;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AmbassadorController
{
    public function __construct(private readonly AmbassadorProgram $program) {}

    /** What the program offers, for everyone. */
    public function about(): Response
    {
        abort_unless($this->program->isOn(), 404);

        return Inertia::render('shop/Ambassadors', ['intro' => $this->program->rules()['intro']]);
    }

    public function show(Request $request, AmbassadorPresenter $presenter): Response
    {
        $ambassador = $this->find($request);
        // Someone who earned something can still see it after the program is switched off.
        abort_unless($ambassador || $this->program->isOn(), 404);

        return Inertia::render('shop/account/Ambassador', [
            'status' => $ambassador?->status,
            'work' => $ambassador?->code ? $presenter->work($ambassador) : null,
            'assets' => $ambassador?->status === AmbassadorStatus::Approved ? AmbassadorAsset::query()->latest('id')->get(['id', 'name']) : [],
        ]);
    }

    public function store(Request $request, Ambassadors $ambassadors): RedirectResponse
    {
        abort_unless($this->program->isOn(), 404);
        $ambassadors->apply($request->user('customer'), $request->validate([
            'profiles' => ['required', 'string', 'max:1000'],
            'about' => ['required', 'string', 'max:3000'],
        ]));
        Notify::success('Your application was sent.');

        return to_route('shop.account.ambassador');
    }

    public function update(Request $request): RedirectResponse
    {
        $values = $request->validate(['payout_details' => ['nullable', 'string', 'max:500']]);
        ($this->find($request) ?? abort(404))->update($values);
        Notify::success('Your payout details were saved.');

        return to_route('shop.account.ambassador');
    }

    public function asset(Request $request, AmbassadorAsset $asset): StreamedResponse
    {
        abort_unless($this->find($request)?->status === AmbassadorStatus::Approved, 404);

        return Storage::disk('local')->download($asset->path, $asset->name.'.'.pathinfo($asset->path, PATHINFO_EXTENSION));
    }

    private function find(Request $request): ?Ambassador
    {
        return Ambassador::query()->where('customer_id', $request->user('customer')->id)->first();
    }
}
