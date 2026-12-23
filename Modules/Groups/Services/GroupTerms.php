<?php

namespace Modules\Groups\Services;

use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Enums\ApplicationStatus;
use Modules\Groups\Models\CustomerGroup;
use Modules\Groups\Models\GroupMember;
use Modules\Groups\Models\GroupProduct;
use Modules\Storefront\Services\BuyerTerms;

/**
 * The terms of the group the signed-in customer is in, or those of an ordinary shopper.
 */
class GroupTerms extends BuyerTerms
{
    public function name(): ?string
    {
        return $this->group()?->name;
    }

    public function percentage(Product $product, int $quantity): float
    {
        return $this->reached($this->tiers($product), $quantity);
    }

    public function usualPercentage(): float
    {
        return $this->reached($this->group()->tiers ?? [], 1);
    }

    public function fixedPrice(ProductVariant $variant): ?string
    {
        return $this->rule($variant->product_id)?->prices[$variant->id] ?? null;
    }

    public function tiers(Product $product): array
    {
        return $this->rule($product->id)?->tiers ?: $this->group()->tiers ?? [];
    }

    public function minimumQuantity(Product $product): int
    {
        return $this->rule($product->id)?->minimum_quantity ?? $this->group()->minimum_quantity ?? 1;
    }

    public function minimumSubtotal(): ?string
    {
        return $this->group()?->minimum_subtotal;
    }

    public function allowsDiscounts(): bool
    {
        return $this->group()->allows_discounts ?? true;
    }

    /** @param  list<array{quantity: int, percentage: string}>  $tiers  From the smallest quantity up. */
    private function reached(array $tiers, int $quantity): float
    {
        return (float) (collect($tiers)->last(fn (array $tier): bool => $tier['quantity'] <= $quantity)['percentage'] ?? 0);
    }

    private function rule(int $productId): ?GroupProduct
    {
        return $this->group()?->products->firstWhere('product_id', $productId);
    }

    /** Looked up once per page and kept with the request, because several services ask for it. */
    private function group(): ?CustomerGroup
    {
        $known = request()->attributes;

        if (! $known->has(self::class)) {
            $known->set(self::class, $this->findGroup());
        }

        return $known->get(self::class);
    }

    private function findGroup(): ?CustomerGroup
    {
        $customer = request()->user('customer');

        return $customer
            ? GroupMember::query()->with('group.products')->where(['customer_id' => $customer->id, 'status' => ApplicationStatus::Approved])->first()?->group
            : null;
    }
}
