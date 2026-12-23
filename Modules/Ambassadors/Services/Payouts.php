<?php

namespace Modules\Ambassadors\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Models\CommissionEntry;
use Modules\Ambassadors\Models\Payout;
use Modules\Ambassadors\Notifications\AmbassadorMail;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Support\Money;

/**
 * What ambassadors are owed and were paid. The money itself is sent outside this app.
 */
class Payouts
{
    public function __construct(private readonly AmbassadorProgram $program) {}

    /** @return array{payable: string, waiting: string, paid: string, currency: string} */
    public function balances(Ambassador $ambassador): array
    {
        $payable = Money::cents((string) $ambassador->entries()->payable()->sum('amount'));

        return [
            'payable' => Money::amount($payable),
            'waiting' => Money::amount(Money::cents((string) $ambassador->entries()->unpaid()->sum('amount')) - $payable),
            'paid' => Money::amount(Money::cents((string) $ambassador->payouts()->where('currency', $this->program->currency())->sum('amount'))),
            'currency' => $this->program->currency(),
        ];
    }

    /** @param  string  $expected  What the user saw and sent. */
    public function record(Ambassador $ambassador, string $expected, ?string $reference, User $user): void
    {
        DB::transaction(function () use ($ambassador, $expected, $reference, $user): void {
            // One at a time, so nothing is paid twice.
            Ambassador::query()->whereKey($ambassador->id)->lockForUpdate()->first();
            $entries = $ambassador->entries()->payable()->get();
            $cents = $entries->sum(fn (CommissionEntry $entry): int => Money::cents($entry->amount));

            if ($cents <= 0 || $cents !== Money::cents($expected)) {
                throw ValidationException::withMessages(['amount' => 'The amount has changed. Please check it again.']);
            }

            $payout = Payout::query()->create([
                'ambassador_id' => $ambassador->id, 'amount' => Money::amount($cents), 'currency' => $this->program->currency(), 'reference' => $reference, 'user_id' => $user->id,
            ]);
            CommissionEntry::query()->whereKey($entries->modelKeys())->update(['payout_id' => $payout->id]);

            AuditEvent::record('ambassador.paid', $ambassador, ['after' => $payout->only(['amount', 'currency', 'reference'])]);
        });

        $ambassador->customer->notify(new AmbassadorMail('ambassador_paid_email'));
    }
}
