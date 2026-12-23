<?php

namespace Modules\Reviews\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Customers\Models\Customer;
use Modules\Reviews\DTOs\ReviewSubject;
use Modules\Reviews\Models\Review;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Models\OrderItem;
use Modules\Storefront\Repositories\ShopProducts;

/**
 * Works out what someone may review, and whether a real order proves they bought it.
 */
class ReviewSubjects
{
    public function __construct(private readonly ShopProducts $products) {}

    /** From an order page, which only the buyer has the link to. */
    public function fromOrder(string $orderToken, int $itemId): ReviewSubject
    {
        $item = $this->receivedItems()->whereRelation('order', 'token', $orderToken)->findOrFail($itemId);

        return new ReviewSubject($item->variant->product, $item, $item->order->customer_id);
    }

    /** From a product page, by a signed-in customer who may or may not have bought it. */
    public function fromProduct(string $slug, Customer $customer): ReviewSubject
    {
        $product = $this->products->findOrFail($slug);
        $item = $this->receivedItems()
            ->whereRelation('order', 'customer_id', $customer->id)
            ->whereRelation('variant', 'product_id', $product->id)
            ->latest('id')->first();

        return new ReviewSubject($product, $item, $customer->id);
    }

    public function isReviewed(ReviewSubject $subject): bool
    {
        return Review::query()
            ->where(fn (Builder $query) => $query
                ->when($subject->purchase, fn (Builder $query, OrderItem $item) => $query->orWhere('order_item_id', $item->id))
                ->when($subject->customerId, fn (Builder $query, int $id) => $query->orWhere(fn (Builder $query) => $query->where(['customer_id' => $id, 'product_id' => $subject->product->id]))))
            ->exists();
    }

    /** @return Builder<OrderItem> */
    private function receivedItems(): Builder
    {
        return OrderItem::query()->with('order', 'variant.product')
            ->whereHas('order', fn (Builder $order) => $order->whereIn('status', OrderStatus::reviewable()));
    }
}
