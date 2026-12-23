<?php

namespace Modules\Loyalty\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\AuditEvent;
use Modules\Customers\Models\Customer;
use Modules\Loyalty\Enums\PointReason;
use Modules\Loyalty\Models\PointEntry;
use Modules\Sales\Enums\DiscountKind;
use Modules\Sales\Models\Discount;
use Modules\Sales\Models\Order;

class Points
{
    public function __construct(private readonly LoyaltyProgram $program) {}

    public function balance(Customer $customer): int
    {
        return (int) PointEntry::query()->where('customer_id', $customer->id)->sum('points');
    }

    /** Gives an order the points it should have now, and takes back those of money that was refunded. Safe to repeat. */
    public function syncOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->find($order->id);

            if (! $order?->customer_id) {
                return;
            }

            $entries = PointEntry::query()->where('order_id', $order->id)->get();
            // Later refunds count from what the order earned, even if the rules have changed or the program is off.
            $whole = $entries->max('order_points') ?? $this->newPoints($order);
            $change = (int) floor(round($whole * $order->keptShare(), 4)) - $entries->sum('points');

            if ($change !== 0) {
                PointEntry::query()->create([
                    'customer_id' => $order->customer_id,
                    'points' => $change,
                    'reason' => $change > 0 ? PointReason::Order : PointReason::Refund,
                    'order_id' => $order->id,
                    'order_points' => $whole,
                ]);
            }
        });
    }

    /** Swaps points for a discount code that works once. */
    public function redeem(Customer $customer, int $points): Discount
    {
        return DB::transaction(function () use ($customer, $points): Discount {
            // One at a time, so a double click cannot spend the same points twice.
            Customer::query()->whereKey($customer->id)->lockForUpdate()->first();
            $reward = $this->program->isOn() ? collect($this->program->rewards())->firstWhere('points', $points) : null;

            if (! $reward || $this->balance($customer) < $points) {
                throw ValidationException::withMessages(['points' => $reward ? 'You do not have enough points.' : 'This reward is no longer offered.']);
            }

            PointEntry::query()->create(['customer_id' => $customer->id, 'points' => -$points, 'reason' => PointReason::Reward]);

            return Discount::query()->create([
                'name' => 'Reward',
                'code' => 'R-'.Str::upper(Str::random(12)),
                'kind' => DiscountKind::Amount,
                'value' => $reward['amount'],
                'product_ids' => [],
                'collection_ids' => [],
                // A smaller order would waste the rest of the code.
                'minimum_subtotal' => $reward['amount'],
                'usage_limit' => 1,
                'is_active' => true,
                'customer_id' => $customer->id,
            ]);
        });
    }

    public function adjust(Customer $customer, int $points, string $note, User $user): void
    {
        DB::transaction(function () use ($customer, $points, $note, $user): void {
            $entry = PointEntry::query()->create([
                'customer_id' => $customer->id, 'points' => $points, 'reason' => PointReason::Adjusted, 'note' => $note, 'user_id' => $user->id,
            ]);

            AuditEvent::record('points.adjusted', $entry, ['after' => $entry->only(['customer_id', 'points', 'note'])]);
        });
    }

    /** Once it is on its way, for the items only. */
    private function newPoints(Order $order): int
    {
        return $this->program->isOn() && $order->isOnItsWay()
            ? (int) floor(round($order->baseGoodsCents() / 100 * $this->program->pointsPerUnit(), 4))
            : 0;
    }
}
