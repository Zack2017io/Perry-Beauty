<?php

namespace Modules\Ambassadors\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Ambassadors\Models\Ambassador;
use Modules\Ambassadors\Notifications\AmbassadorMail;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Core\Models\AuditEvent;
use Modules\Customers\Models\Customer;
use Modules\Sales\Enums\DiscountKind;
use Modules\Sales\Models\Discount;
use Modules\Sales\Services\DiscountService;

/**
 * Takes applications, and starts and ends the work of ambassadors.
 */
class Ambassadors
{
    public function __construct(
        private readonly AmbassadorProgram $program,
        private readonly DiscountService $discounts,
    ) {}

    /** @param  array{profiles: string, about: string}  $values */
    public function apply(Customer $customer, array $values): void
    {
        $ambassador = Ambassador::query()->createOrFirst(['customer_id' => $customer->id], [...$values, 'status' => ApplicationStatus::Applied]);

        if (! $ambassador->wasRecentlyCreated) {
            throw ValidationException::withMessages(['about' => 'You have already applied.']);
        }
    }

    /** Approves an ambassador, or changes one who already is. */
    public function approve(Ambassador $ambassador, string $code, ?string $percentage): void
    {
        $isNew = $ambassador->status !== ApplicationStatus::Approved;

        $this->change($ambassador, [
            'status' => ApplicationStatus::Approved,
            'code' => $code,
            'commission_percentage' => $percentage,
        ], fn () => $this->saveDiscount($ambassador, $code));

        if ($isNew) {
            $ambassador->customer->notify(new AmbassadorMail('ambassador_approved_email'));
        }
    }

    /** Turns an application down, or ends the work of an ambassador. What they earned stays theirs. */
    public function stop(Ambassador $ambassador): void
    {
        $isApplication = $ambassador->status === ApplicationStatus::Applied;

        $this->change($ambassador, ['status' => $isApplication ? ApplicationStatus::Declined : ApplicationStatus::Ended], function () use ($ambassador): void {
            if ($ambassador->discount) {
                $this->discounts->save($ambassador->discount, ['is_active' => false]);
            }
        });

        if ($isApplication) {
            $ambassador->customer->notify(new AmbassadorMail('ambassador_declined_email'));
        }
    }

    /** @param  array<string, mixed>  $values */
    private function change(Ambassador $ambassador, array $values, callable $also): void
    {
        DB::transaction(function () use ($ambassador, $values, $also): void {
            $before = $ambassador->only(array_keys($values));
            $also();
            $ambassador->update($values);

            AuditEvent::record('ambassador.updated', $ambassador, ['before' => $before, 'after' => $ambassador->only(array_keys($values))]);
        });
    }

    /** Their code is an ordinary discount, so its rules can be changed for each ambassador under Discounts. */
    private function saveDiscount(Ambassador $ambassador, string $code): void
    {
        $percentage = $this->program->rules()['discount_percentage'];

        if ($ambassador->discount) {
            $this->discounts->save($ambassador->discount, ['code' => $code, 'is_active' => true]);
        } elseif ($percentage !== null && $ambassador->status !== ApplicationStatus::Approved) {
            $discount = new Discount;
            $this->discounts->save($discount, [
                'name' => 'Ambassador offer', 'code' => $code, 'kind' => DiscountKind::Percentage, 'value' => $percentage,
                'product_ids' => [], 'collection_ids' => [], 'is_active' => true,
            ]);
            $ambassador->discount()->associate($discount);
        }
    }
}
