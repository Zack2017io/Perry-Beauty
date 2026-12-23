<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\StoreSettings;
use Modules\Sales\DTOs\BagLine;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\CartItem;
use Modules\Storefront\Services\Availability;
use Modules\Storefront\Services\ShopCurrency;

/**
 * The bag of whoever sends this request, found by a cookie.
 */
class Bag
{
    public const COOKIE = 'bag';

    public const MAX_QUANTITY = 999;

    /** Stripe takes 100 lines, and delivery is one of them. */
    public const MAX_LINES = 99;

    public function __construct(
        private readonly Availability $availability,
        private readonly ShopCurrency $currency,
        private readonly StoreSettings $settings,
    ) {}

    public function count(): int
    {
        return (int) $this->cart()?->items()->sum('quantity');
    }

    /** @return Collection<int, BagLine> */
    public function lines(): Collection
    {
        $items = $this->cart()?->items()->with('variant.product.photos', 'variant.product.collections', 'variant.optionValues')->get() ?? collect();
        $available = $this->availability->quantities($items->pluck('product_variant_id'));

        return $items->toBase()->map(fn (CartItem $item): BagLine => new BagLine(
            $item->variant,
            $this->currency->price($item->variant),
            $item->quantity,
            $this->problem($item->variant, $item->quantity, $available[$item->product_variant_id]),
        ));
    }

    public function add(ProductVariant $variant, int $quantity): void
    {
        DB::transaction(function () use ($variant, $quantity): void {
            $cart = $this->lock() ?? $this->start();
            $current = $cart->items()->where('product_variant_id', $variant->id)->value('quantity') ?? 0;

            if (! $current && $cart->items()->count() >= self::MAX_LINES) {
                throw ValidationException::withMessages(['quantity' => 'Your bag is full.']);
            }

            $this->save($cart, $variant, $current + $quantity);
        });
    }

    public function setQuantity(ProductVariant $variant, int $quantity): void
    {
        DB::transaction(function () use ($variant, $quantity): void {
            $cart = $this->lock();

            if ($cart?->items()->where('product_variant_id', $variant->id)->exists()) {
                $this->save($cart, $variant, $quantity);
            }
        });
    }

    public function remove(int $variantId): void
    {
        $this->cart()?->items()->where('product_variant_id', $variantId)->delete();
    }

    public function cart(bool $forUpdate = false): ?Cart
    {
        $token = request()->cookie(self::COOKIE);

        return is_string($token) ? Cart::query()->where('token', $token)->when($forUpdate, fn ($query) => $query->lockForUpdate())->first() : null;
    }

    /** Holds the bag until the transaction ends, so a double click cannot order it twice. */
    public function lock(): ?Cart
    {
        return $this->cart(forUpdate: true);
    }

    private function save(Cart $cart, ProductVariant $variant, int $quantity): void
    {
        $available = $this->availability->quantities(collect([$variant->id]))[$variant->id];

        if ($problem = $this->problem($variant, $quantity, $available)) {
            throw ValidationException::withMessages(['quantity' => $problem]);
        }

        $cart->items()->updateOrCreate(['product_variant_id' => $variant->id], ['quantity' => $quantity]);
    }

    private function problem(ProductVariant $variant, int $quantity, int $available): ?string
    {
        return match (true) {
            $variant->trashed(), $variant->price === null, $variant->product->status !== ProductStatus::Active => 'No longer for sale.',
            $available < 1 => 'Sold out.',
            $quantity > $available => "Only {$available} left.",
            $quantity > self::MAX_QUANTITY => 'You can order up to '.self::MAX_QUANTITY.' at a time.',
            default => null,
        };
    }

    private function start(): Cart
    {
        $cart = Cart::query()->create(['token' => Str::random(40)]);
        Cookie::queue(self::COOKIE, $cart->token, $this->settings->get('bag_days') * 24 * 60);

        return $cart;
    }
}
