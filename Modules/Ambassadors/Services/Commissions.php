<?php

namespace Modules\Ambassadors\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Ambassadors\Enums\AmbassadorStatus;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Models\Referral;
use Modules\Core\Support\Money;
use Modules\Sales\Models\Order;

/**
 * Finds out which ambassador brought an order in, and what they earn from it.
 */
class Commissions
{
    public const COOKIE = 'ref';

    public function __construct(private readonly AmbassadorProgram $program) {}

    /** The code of an ambassador counts before the link the shopper came by. */
    public function noteReferral(Order $order): void
    {
        if (! $this->program->isOn()) {
            return;
        }

        $byCode = $order->discount_id ? $this->working()->where('discount_id', $order->discount_id)->first() : null;
        $ambassador = $byCode ?? $this->fromCookie();

        if ($ambassador && ! $this->isOwnOrder($ambassador, $order)) {
            Referral::query()->create([
                'ambassador_id' => $ambassador->id,
                'order_id' => $order->id,
                'via' => $byCode ? 'code' : 'link',
                'percentage' => $ambassador->commission_percentage ?? $this->program->rules()['commission_percentage'],
            ]);
        }
    }

    /** Gives the commission an order should bring now, and takes back that of money that was refunded. Safe to repeat. */
    public function syncOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->find($order->id);
            $referral = $order ? Referral::query()->where('order_id', $order->id)->first() : null;

            if (! $referral || ($referral->commission === null && ! $order->isOnItsWay())) {
                return;
            }

            if ($referral->commission === null) {
                $referral->update(['commission' => Money::amount((int) round($order->baseGoodsCents() * (float) $referral->percentage / 100))]);
            }

            $due = (int) round(Money::cents($referral->commission) * $order->keptShare());
            $change = $due - Money::cents((string) $referral->entries()->sum('amount'));

            if ($change !== 0) {
                $referral->entries()->create(['ambassador_id' => $referral->ambassador_id, 'amount' => Money::amount($change), 'currency' => $order->base_currency]);
            }
        });
    }

    /** @return Builder<Ambassador> */
    public function working(): Builder
    {
        return Ambassador::query()->where('status', AmbassadorStatus::Approved);
    }

    private function fromCookie(): ?Ambassador
    {
        $code = request()->cookie(self::COOKIE);

        return is_string($code) ? $this->working()->where('code', $code)->first() : null;
    }

    private function isOwnOrder(Ambassador $ambassador, Order $order): bool
    {
        return $order->customer_id === $ambassador->customer_id || strcasecmp($order->email, $ambassador->customer->email) === 0;
    }
}
