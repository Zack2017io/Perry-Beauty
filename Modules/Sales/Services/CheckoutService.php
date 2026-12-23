<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Support\Money;
use Modules\Inventory\Services\StockService;
use Modules\Payments\DTOs\Payment;
use Modules\Payments\Enums\PaymentState;
use Modules\Payments\Exceptions\UnknownTaxLocation;
use Modules\Sales\DTOs\BagDiscount;
use Modules\Sales\DTOs\BagLine;
use Modules\Sales\DTOs\CheckoutData;
use Modules\Sales\Enums\OrderStatus;
use Modules\Sales\Events\OrderReserved;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\Discount;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\ShippingRate;
use Modules\Storefront\Services\Availability;
use Modules\Storefront\Services\BuyerTerms;
use Modules\Storefront\Services\ShopCurrency;
use Throwable;

/**
 * Turns the bag into an order and opens the page to pay it. Prices always come from the database,
 * never from the browser.
 */
class CheckoutService
{
    public function __construct(
        private readonly Availability $availability,
        private readonly Bag $bag,
        private readonly Discounts $discounts,
        private readonly GiftCardPayments $giftCards,
        private readonly OrderPayments $payments,
        private readonly OrderService $orders,
        private readonly OrderTaxes $taxes,
        private readonly ShippingService $shipping,
        private readonly StockService $stock,
        private readonly ShopCurrency $currency,
        private readonly BuyerTerms $terms,
    ) {}

    /** @return string The page to send the customer to: Stripe's, or the order when nothing is left to pay. */
    public function placeOrder(CheckoutData $data): string
    {
        $cart = $this->bag->cart();
        $this->payments->leave($cart);
        $order = $this->reserve($data);

        try {
            $this->useGiftCard($order, $cart);

            if ($order->dueCents() > 0) {
                return $this->payments->start($order);
            }
        } catch (ValidationException $problem) {
            $this->orders->discardUnpaid($order);

            throw $problem;
        } catch (UnknownTaxLocation) {
            $this->orders->discardUnpaid($order);

            throw ValidationException::withMessages(['address.postal_code' => 'We could not work out the sales tax for this address. Please check the ZIP or postal code.']);
        } catch (Throwable $error) {
            report($error);
            $this->orders->discardUnpaid($order);

            throw ValidationException::withMessages(['bag' => 'The payment page could not be opened. Nothing was charged. Please try again.']);
        }

        $this->orders->confirmPaid($order, new Payment(PaymentState::Paid));

        return route('shop.order', $order->token);
    }

    private function useGiftCard(Order $order, ?Cart $cart): void
    {
        if ($cart?->gift_card_id && $order->dueCents() > 0) {
            $this->taxes->add($order);
            $this->giftCards->pay($order, $cart->gift_card_id);
        }
    }

    /** Holds the items while the customer pays. The bag stays full until they have. */
    private function reserve(CheckoutData $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $cart = $this->bag->lock();
            $this->refuseSecondOrder($cart);
            $lines = $this->readyLines();
            $rate = $lines->every->isGiftCard() ? ShippingRate::byEmail() : $this->shipping->findRate($data->shippingRateId, $data->address['country'])
                ?? throw ValidationException::withMessages(['shipping_rate_id' => 'Choose how you want your order delivered.']);

            $discount = $this->discounts->forBag($lines, $cart, $data->email);
            $this->holdDiscount($discount, $lines, $data->email);

            $order = $this->createOrder($data, $cart, $lines, $rate, $discount);
            $this->addItems($order, $lines, $discount);
            OrderReserved::dispatch($order);

            return $order;
        });
    }

    /** A double click, or a payment that Stripe is still working on. */
    private function refuseSecondOrder(?Cart $cart): void
    {
        if ($cart && Order::query()->where(['cart_id' => $cart->id, 'status' => OrderStatus::Unpaid])->exists()) {
            throw ValidationException::withMessages(['bag' => 'A payment for this bag is still in progress. Please wait a moment, then try again.']);
        }
    }

    /** @return Collection<int, BagLine> */
    private function readyLines(): Collection
    {
        $lines = $this->bag->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['bag' => 'Your bag is empty.']);
        }

        if ($lines->whereNotNull('problem')->isNotEmpty()) {
            throw ValidationException::withMessages(['bag' => 'Something in your bag is no longer available. Please check your bag.']);
        }

        if ($problem = $this->bag->orderProblem($lines)) {
            throw ValidationException::withMessages(['bag' => $problem]);
        }

        return $lines;
    }

    /**
     * Two people cannot both take the last use of a discount.
     *
     * @param  Collection<int, BagLine>  $lines
     */
    private function holdDiscount(BagDiscount $discount, Collection $lines, string $email): void
    {
        $id = $discount->applied?->discount->id;
        $held = $id ? Discount::query()->lockForUpdate()->find($id) : null;

        if ($id && (! $held || $this->discounts->problem($held, $lines, $email))) {
            throw ValidationException::withMessages(['bag' => 'Your discount is no longer available. Please check the new total, then order again.']);
        }
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function createOrder(CheckoutData $data, Cart $cart, Collection $lines, ShippingRate $rate, BagDiscount $discount): Order
    {
        $subtotal = $lines->sum(fn (BagLine $line): int => $line->totalCents());
        $goods = $subtotal - $discount->cents();
        $shipping = $discount->freesDelivery() ? 0 : $this->shipping->cents($rate, $goods);

        if ($goods + $shipping !== Money::cents($data->expectedTotal) || $this->currency->code() !== $data->expectedCurrency) {
            throw ValidationException::withMessages(['bag' => $discount->problem ?? 'A price changed while you were here. Please check the new total, then order again.']);
        }

        return Order::query()->create([
            'token' => Str::random(40),
            'cart_id' => $cart->id,
            'customer_id' => $data->customerId,
            'customer_group' => $this->terms->name(),
            'status' => OrderStatus::Unpaid,
            'email' => $data->email,
            'address' => $data->address,
            'currency' => $this->currency->code(),
            'base_currency' => $this->currency->baseCode(),
            'exchange_rate' => $this->currency->rate(),
            'subtotal' => Money::amount($subtotal),
            'shipping_name' => $rate->name,
            'shipping_price' => Money::amount($shipping),
            'discount_id' => $discount->applied?->discount->id,
            'discount_name' => $discount->applied?->label(),
            'discount_total' => Money::amount($discount->cents()),
            'total' => Money::amount($goods + $shipping),
        ]);
    }

    /** @param  Collection<int, BagLine>  $lines */
    private function addItems(Order $order, Collection $lines, BagDiscount $discount): void
    {
        foreach ($lines->sortBy('variant.id') as $line) {
            $order->items()->create([
                'product_variant_id' => $line->variant->id,
                'product_name' => $line->variant->product->name,
                'variant_title' => $line->variant->title,
                'sku' => $line->variant->sku,
                'price' => $line->price,
                'base_price' => $line->variant->price,
                'quantity' => $line->quantity,
                'is_gift_card' => $line->isGiftCard(),
                'total' => Money::amount($line->totalCents()),
                'discount' => Money::amount($discount->applied->centsByVariant[$line->variant->id] ?? 0),
                'stock_taken' => $this->availability->isTracked() && ! $line->isGiftCard()
                    ? $this->stock->take($line->variant->id, $line->quantity, "Order {$order->id}")
                    : [],
            ]);
        }
    }
}
