<?php

namespace Modules\Loyalty\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Loyalty\Models\PointEntry;
use Modules\Loyalty\Services\LoyaltyProgram;
use Modules\Loyalty\Services\Points;
use Modules\Sales\Models\Discount;
use Modules\Storefront\Services\ShopCurrency;

class RewardController
{
    public function __construct(
        private readonly LoyaltyProgram $program,
        private readonly Points $points,
    ) {}

    public function index(Request $request, ShopCurrency $currency): Response
    {
        abort_unless($this->program->isOn(), 404);
        $customer = $request->user('customer');

        return Inertia::render('shop/account/Rewards', [
            'balance' => $this->points->balance($customer),
            'pointsPerUnit' => $this->program->pointsPerUnit(),
            'currency' => $currency->baseCode(),
            'rewards' => $this->program->rewards(),
            'codes' => Discount::query()->where(['customer_id' => $customer->id, 'is_active' => true])->whereDoesntHave('orders')->latest('id')->get(['id', 'code', 'value']),
            'entries' => PointEntry::query()->where('customer_id', $customer->id)->latest('id')->simplePaginate(20, ['id', 'points', 'reason', 'note', 'order_id', 'created_at']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $code = $this->points->redeem($request->user('customer'), (int) $request->validate(['points' => ['required', 'integer']])['points'])->code;
        Notify::success("Your code is {$code}.");

        return to_route('shop.account.rewards');
    }
}
