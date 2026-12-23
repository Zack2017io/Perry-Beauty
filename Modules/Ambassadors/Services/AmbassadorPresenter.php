<?php

namespace Modules\Ambassadors\Services;

use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Models\CommissionEntry;

class AmbassadorPresenter
{
    public function __construct(
        private readonly AmbassadorProgram $program,
        private readonly Payouts $payouts,
    ) {}

    /** @return array<string, mixed> What the ambassador themselves may see: nothing about who bought. */
    public function work(Ambassador $ambassador): array
    {
        return [
            'code' => $ambassador->code,
            'hasDiscount' => $ambassador->discount?->is_active ?? false,
            'link' => route('shop.referral', $ambassador->code),
            'percentage' => $ambassador->commission_percentage ?? $this->program->rules()['commission_percentage'],
            'minimumPayout' => $this->program->rules()['minimum_payout'],
            'daysToWait' => $this->program->daysToWait(),
            'payoutDetails' => $ambassador->payout_details,
            ...$this->history($ambassador),
        ];
    }

    /** @return array<string, mixed> */
    public function history(Ambassador $ambassador): array
    {
        return [
            'balances' => $this->payouts->balances($ambassador),
            'entries' => $ambassador->entries()->with('referral')->latest('id')->simplePaginate(20)
                ->through(fn (CommissionEntry $entry): array => [
                    ...$entry->only(['id', 'amount', 'currency', 'created_at']),
                    'orderId' => $entry->referral->order_id,
                    'via' => $entry->referral->via,
                    'isPaid' => $entry->payout_id !== null,
                ]),
            'payouts' => $ambassador->payouts()->latest('id')->get(['id', 'amount', 'currency', 'reference', 'created_at']),
        ];
    }
}
