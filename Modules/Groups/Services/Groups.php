<?php

namespace Modules\Groups\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\AuditEvent;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Models\GroupProduct;

/**
 * Saves groups and what they get.
 */
class Groups
{
    /** @param  array<string, mixed>  $values */
    public function save(CustomerGroup $group, array $values): void
    {
        DB::transaction(function () use ($group, $values): void {
            $before = $group->exists ? $group->only($group->getFillable()) : null;
            $group->fill($values)->save();

            AuditEvent::record($before ? 'customer_group.updated' : 'customer_group.created', $group, array_filter([
                'before' => $before,
                'after' => $group->only($group->getFillable()),
            ]));
        });
    }

    public function delete(CustomerGroup $group): void
    {
        DB::transaction(function () use ($group): void {
            $group->delete();
            AuditEvent::record('customer_group.deleted', $group, ['before' => $group->only($group->getFillable())]);
        });
    }

    /** @param  array{tiers: list<array<string, mixed>>, minimum_quantity: ?int, prices: array<int, string>}  $values  All empty when the product follows the group. */
    public function saveProduct(CustomerGroup $group, int $productId, array $values): void
    {
        DB::transaction(function () use ($group, $productId, $values): void {
            $rule = $group->products()->firstOrNew(['product_id' => $productId]);
            $before = $rule->exists ? $this->snapshot($rule) : null;

            array_filter($values) ? $rule->fill($values)->save() : $group->products()->where('product_id', $productId)->delete();

            AuditEvent::record('customer_group.product_updated', $group, ['before' => $before, 'after' => ['product_id' => $productId, ...$values]]);
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(GroupProduct $rule): array
    {
        return $rule->only(['product_id', 'tiers', 'minimum_quantity', 'prices']);
    }
}
