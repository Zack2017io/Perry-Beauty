<?php

namespace Modules\Storefront\Services;

use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;

/**
 * What this shopper gets that others do not. These are the terms of an ordinary shopper; the Groups
 * module binds its own class for members of a customer group.
 */
class BuyerTerms
{
    /** Who these terms are for, or null for an ordinary shopper. */
    public function name(): ?string
    {
        return null;
    }

    /** What comes off the price when they buy this many of the product, all variants together. */
    public function percentage(Product $product, int $quantity): float
    {
        return 0;
    }

    /** What comes off most products when they buy one. */
    public function usualPercentage(): float
    {
        return 0;
    }

    /** Their own price for a variant, in the store's own currency. It counts only when it is the lower one. */
    public function fixedPrice(ProductVariant $variant): ?string
    {
        return null;
    }

    /** @return list<array{quantity: int, percentage: string}> From the smallest quantity up. */
    public function tiers(Product $product): array
    {
        return [];
    }

    /** The least they may buy of a product, all variants together. */
    public function minimumQuantity(Product $product): int
    {
        return 1;
    }

    /** The least an order must cost before delivery, in the store's own currency. */
    public function minimumSubtotal(): ?string
    {
        return null;
    }

    public function allowsDiscounts(): bool
    {
        return true;
    }
}
