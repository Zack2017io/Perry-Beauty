<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Sales\Models\Discount;

class DiscountService
{
    /** @param  array<string, mixed>  $values */
    public function save(Discount $discount, array $values): void
    {
        DB::transaction(function () use ($discount, $values): void {
            $before = $discount->exists ? $this->snapshot($discount) : null;
            $discount->fill($values)->save();

            AuditEvent::record($before ? 'discount.updated' : 'discount.created', $discount, array_filter([
                'before' => $before,
                'after' => $this->snapshot($discount),
            ]));
        });
    }

    /** Orders keep the name and the amount. */
    public function delete(Discount $discount): void
    {
        DB::transaction(function () use ($discount): void {
            $discount->delete();
            AuditEvent::record('discount.deleted', $discount, ['before' => $this->snapshot($discount)]);
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Discount $discount): array
    {
        return $discount->only($discount->getFillable());
    }
}
