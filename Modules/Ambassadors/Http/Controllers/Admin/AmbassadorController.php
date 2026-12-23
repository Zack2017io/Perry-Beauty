<?php

namespace Modules\Ambassadors\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ambassadors\Enums\AmbassadorPermission;
use Modules\Ambassadors\Enums\AmbassadorStatus;
use Modules\Ambassadors\Http\Requests\AmbassadorRequest;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Services\AmbassadorPresenter;
use Modules\Ambassadors\Services\AmbassadorProgram;
use Modules\Ambassadors\Services\Ambassadors;
use Modules\Ambassadors\Services\Payouts;
use Modules\Core\Services\Notify;
use Modules\Core\Support\Like;

class AmbassadorController
{
    public function __construct(
        private readonly Ambassadors $ambassadors,
        private readonly AmbassadorProgram $program,
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->enum('status', AmbassadorStatus::class);

        return Inertia::render('admin/ambassadors/Index', [
            'filters' => ['search' => $search, 'status' => $status],
            'currency' => $this->program->currency(),
            'minimumPayout' => $this->program->rules()['minimum_payout'],
            'ambassadors' => Ambassador::query()->with('customer:id,name,email')
                ->withSum(['entries as payable' => fn ($entries) => $entries->payable()], 'amount')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->whereLike('code', Like::contains($search))
                    ->orWhereHas('customer', fn ($customer) => $customer->whereAny(['name', 'email'], 'ilike', Like::contains($search)))))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(50)->withQueryString()
                ->through(fn (Ambassador $ambassador): array => [
                    ...$ambassador->only(['id', 'status', 'code']),
                    'name' => $ambassador->customer->name,
                    'email' => $ambassador->customer->email,
                    'payable' => $ambassador->payable ?? '0.00',
                ]),
        ]);
    }

    public function show(Request $request, Ambassador $ambassador, AmbassadorPresenter $presenter): Response
    {
        return Inertia::render('admin/ambassadors/Show', [
            'ambassador' => [
                ...$ambassador->only(['id', 'status', 'profiles', 'about', 'code', 'commission_percentage', 'discount_id']),
                ...$ambassador->customer->only(['name', 'email']),
                'payoutDetails' => $request->user()->can(AmbassadorPermission::PayAmbassadors) ? $ambassador->payout_details : null,
            ],
            'usualPercentage' => $this->program->rules()['commission_percentage'],
            ...$presenter->history($ambassador),
        ]);
    }

    public function update(AmbassadorRequest $request, Ambassador $ambassador): RedirectResponse
    {
        $this->ambassadors->approve($ambassador, $request->validated('code'), $request->validated('commission_percentage'));
        Notify::success("{$ambassador->customer->name} was saved.");

        return to_route('admin.ambassadors.show', $ambassador);
    }

    public function destroy(Ambassador $ambassador): RedirectResponse
    {
        $this->ambassadors->stop($ambassador);
        Notify::success("{$ambassador->customer->name} is now {$ambassador->status->value}.");

        return to_route('admin.ambassadors.show', $ambassador);
    }

    public function pay(Request $request, Ambassador $ambassador, Payouts $payouts): RedirectResponse
    {
        $values = $request->validate(['amount' => ['required', 'decimal:0,2'], 'reference' => ['nullable', 'string', 'max:200']]);
        $payouts->record($ambassador, $values['amount'], $values['reference'] ?? null, $request->user());
        Notify::success('The payout was recorded.');

        return to_route('admin.ambassadors.show', $ambassador);
    }
}
