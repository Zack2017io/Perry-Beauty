<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Collection;
use Modules\Core\Support\Money;
use Modules\Sales\DTOs\AppliedDiscount;
use Modules\Sales\DTOs\BagDiscount;
use Modules\Sales\DTOs\BagLine;
use Modules\Sales\Enums\DiscountKind;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Discount;
use Modules\Storefront\Services\BuyerTerms;
use Modules\Storefront\Services\ShopCurrency;

/**
 * Finds the one discount a bag gets: the code the shopper typed, unless an automatic one saves more.
 */
class Discounts
{
    public function __construct(
        private readonly ShopCurrency $currency,
        private readonly BuyerTerms $terms,
    ) {}

    /** @param  Collection<int, BagLine>  $lines */
    public function forBag(Collection $lines, ?Cart $cart, ?string $email): BagDiscount
    {
        $lines = $lines->whereNull('problem');
        $code = $cart?->discount_code;
        $problem = $code ? $this->codeProblem($code, $lines, $email) : null;
        $typed = $code && ! $problem ? $this->apply($this->find($code), $lines) : null;
        $automatic = $this->bestAutomatic($lines);

        return $typed && ($typed->freesDelivery() || $typed->cents() >= ($automatic?->cents() ?? 0))
            ? new BagDiscount($typed, $code, null)
            : new BagDiscount($automatic, $code, $problem ?? ($code ? 'Your bag already has a better discount.' : null));
    }

    /** @param  Collection<int, BagLine>  $lines */
    public function codeProblem(string $code, Collection $lines, ?string $email): ?string
    {
        $discount = $this->find($code);

        if (! $this->terms->allowsDiscounts()) {
            return "Discount codes do not work with {$this->terms->name()} prices.";
        }

        return $discount ? $this->problem($discount, $lines, $email) : 'This code is not valid.';
    }

    /**
     * Why this discount cannot be used, or null when it can.
     *
     * @param  Collection<int, BagLine>  $lines
     */
    public function problem(Discount $discount, Collection $lines, ?string $email): ?string
    {
        $lines = $this->linesFor($discount, $lines);
        $minimum = $discount->minimum_subtotal === null ? null : $this->currency->convert($discount->minimum_subtotal);

        return match (true) {
            ! $discount->is_active, $discount->starts_at?->isFuture() => 'This code is not valid.',
            $discount->ends_at?->isPast() => 'This code has expired.',
            $discount->usage_limit !== null && $discount->orders()->count() >= $discount->usage_limit => 'This code has been used up.',
            $discount->once_per_customer && $email && $discount->orders()->where('email', $email)->exists() => 'You have already used this code.',
            $lines->isEmpty() => 'This code is not for anything in your bag.',
            $minimum !== null && $this->subtotal($lines) < Money::cents($minimum) => "This code needs an order of at least {$this->currency->code()} {$minimum}.",
            $lines->sum('quantity') < $discount->minimum_quantity => "This code needs at least {$discount->minimum_quantity} items.",
            default => null,
        };
    }

    private function find(string $code): ?Discount
    {
        return Discount::query()->where('code', $code)->first();
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function bestAutomatic(Collection $lines): ?AppliedDiscount
    {
        if (! $this->terms->allowsDiscounts()) {
            return null;
        }

        return Discount::query()->whereNull('code')->where('is_active', true)->orderBy('id')->get()
            ->filter(fn (Discount $discount): bool => $this->problem($discount, $lines, null) === null)
            ->map(fn (Discount $discount): AppliedDiscount => $this->apply($discount, $lines))
            ->sortByDesc(fn (AppliedDiscount $applied): int => $applied->cents())->first();
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function apply(Discount $discount, Collection $lines): AppliedDiscount
    {
        $lines = $this->linesFor($discount, $lines);

        return new AppliedDiscount($discount, match ($discount->kind) {
            DiscountKind::Percentage => $this->takePercentage($lines, (float) $discount->value),
            DiscountKind::Amount => $this->takeAmount($lines, Money::cents($this->currency->convert($discount->value))),
            DiscountKind::FreeDelivery => [],
        });
    }

    /**
     * @param  Collection<int, BagLine>  $lines
     * @return Collection<int, BagLine> The items it applies to. Never gift cards, or a code would buy money for less.
     */
    private function linesFor(Discount $discount, Collection $lines): Collection
    {
        $lines = $lines->reject(fn (BagLine $line): bool => $line->isGiftCard());

        if (! $discount->product_ids && ! $discount->collection_ids) {
            return $lines;
        }

        return $lines->filter(fn (BagLine $line): bool => in_array($line->variant->product_id, $discount->product_ids, true)
            || $line->variant->product->collections->whereIn('id', $discount->collection_ids)->isNotEmpty());
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function subtotal(Collection $lines): int
    {
        return $lines->sum(fn (BagLine $line): int => $line->totalCents());
    }

    /**
     * @param  Collection<int, BagLine>  $lines
     * @return array<int, int>
     */
    private function takePercentage(Collection $lines, float $percentage): array
    {
        return $lines->mapWithKeys(fn (BagLine $line): array => [$line->variant->id => (int) round($line->totalCents() * $percentage / 100)])->all();
    }

    /**
     * Spreads the amount over the items by what they cost, without losing a cent.
     *
     * @param  Collection<int, BagLine>  $lines
     * @return array<int, int>
     */
    private function takeAmount(Collection $lines, int $cents): array
    {
        $subtotalLeft = $this->subtotal($lines);
        $left = min($cents, $subtotalLeft);
        $parts = [];

        foreach ($lines as $line) {
            $part = $subtotalLeft > 0 ? (int) round($left * $line->totalCents() / $subtotalLeft) : 0;
            $parts[$line->variant->id] = $part;
            $left -= $part;
            $subtotalLeft -= $line->totalCents();
        }

        return $parts;
    }
}
