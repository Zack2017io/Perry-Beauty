<?php

namespace Modules\Loyalty\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Loyalty\Http\Requests\LoyaltyProgramRequest;
use Modules\Loyalty\Services\LoyaltyProgram;

class LoyaltyProgramController
{
    public function __construct(private readonly LoyaltyProgram $program) {}

    public function edit(): Response
    {
        return Inertia::render('admin/loyalty/Program', ['program' => [
            'is_on' => $this->program->isOn(),
            'points_per_unit' => $this->program->pointsPerUnit(),
            'rewards' => $this->program->rewards(),
        ]]);
    }

    public function update(LoyaltyProgramRequest $request): RedirectResponse
    {
        $this->program->update($request->program());
        Notify::success('The loyalty program was saved.');

        return to_route('admin.loyalty.edit');
    }
}
