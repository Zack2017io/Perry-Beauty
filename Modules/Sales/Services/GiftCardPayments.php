<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Support\Money;
use Modules\Sales\DTOs\BagLine;
use Modules\Sales\Models\Cart;
use Modules\Sales\Models\GiftCard;
use Modules\Sales\Models\Order;
use Modules\Storefront\Services\ShopCurrency;

/**
 * Pays for orders with a gift card. A card keeps its own currency and is converted at today's rate.
 */
class GiftCardPayments
{
    /** shortcut: Stripe's least charge in dollars, look it up per currency when a store offers one with a higher least, such as MXN */
    private const LEAST_CHARGE_CENTS = 50;

    public function __construct(private readonly ShopCurrency $currency) {}

    /**
     * @param  Collection<int, BagLine>  $lines
     * @return array{lastFour: string, available: string, problem: ?string}|null
     */
    public function forBag(?Cart $cart, Collection $lines): ?array
    {
        $card = $cart?->giftCard;

        return $card ? [
            'lastFour' => $card->last_four,
            'available' => Money::amount($this->availableCents($card)),
            'problem' => $this->problem($card, $lines->isNotEmpty() && $lines->every(fn (BagLine $line): bool => $line->isGiftCard())),
        ] : null;
    }

    public function problem(GiftCard $card, bool $buysOnlyGiftCards): ?string
    {
        return match (true) {
            ! $card->is_active => 'This gift card is switched off. Please contact us.',
            $card->isExpired() => 'This gift card has expired.',
            $this->currency->rateFrom($card->currency) === null => "This gift card is in {$card->currency}, which we no longer take. Please contact us.",
            $this->availableCents($card) === 0 => 'This gift card is empty.',
            $buysOnlyGiftCards => 'A gift card cannot buy another gift card.',
            default => null,
        };
    }

    /** Takes as much of the order as the card can pay. Call giveBack() if the order is not placed after all. */
    public function pay(Order $order, int $cardId): void
    {
        DB::transaction(function () use ($order, $cardId): void {
            $card = GiftCard::query()->lockForUpdate()->findOrFail($cardId);

            if ($problem = $this->problem($card, $order->hasOnlyGiftCards())) {
                throw ValidationException::withMessages(['bag' => $problem]);
            }

            $available = $this->availableCents($card);
            $cents = $this->payableCents($order, $available);
            // An emptied card is emptied exactly, whatever the rate rounds to.
            $taken = $cents === $available ? Money::cents($card->balance) : min(Money::cents($card->balance), (int) round($cents / $this->currency->rateFrom($card->currency)));

            $card->decrement('balance', Money::amount($taken));
            $order->update(['gift_card_id' => $card->id, 'gift_card_total' => Money::amount($cents), 'gift_card_taken' => Money::amount($taken)]);
        });
    }

    /** For an order that was never placed. */
    public function giveBack(Order $order): void
    {
        if ($order->gift_card_id) {
            GiftCard::query()->whereKey($order->gift_card_id)->increment('balance', $order->gift_card_taken);
        }
    }

    /** Puts this many cents of the order's currency back on the card. Call it inside a transaction. */
    public function refund(Order $order, int $cents): void
    {
        if ($cents === 0) {
            return;
        }

        $paid = Money::cents($order->gift_card_total);
        $before = Money::cents($order->gift_card_refunded);
        // Counted from the start each time, so several refunds add up to exactly what was taken.
        $onCard = fn (int $refunded): int => (int) round(Money::cents($order->gift_card_taken) * $refunded / $paid);

        GiftCard::query()->whereKey($order->gift_card_id)->increment('balance', Money::amount($onCard($before + $cents) - $onCard($before)));
        $order->update(['gift_card_refunded' => Money::amount($before + $cents)]);
    }

    /** All but the gift cards in the order, and never so much that Stripe refuses the small rest. */
    private function payableCents(Order $order, int $available): int
    {
        $total = Money::cents($order->total);
        $giftCards = $order->items->where('is_gift_card', true)->sum(fn ($item): int => Money::cents($item->total));
        $cents = min($available, $total - $giftCards);
        $rest = $total - $cents;

        return $rest > 0 && $rest < self::LEAST_CHARGE_CENTS ? max(0, $cents - (self::LEAST_CHARGE_CENTS - $rest)) : $cents;
    }

    /** The balance in the shopper's currency. */
    private function availableCents(GiftCard $card): int
    {
        // Rounded first, because 0.1 + 0.2 style errors would make floor() lose a cent.
        return (int) floor(round(Money::cents($card->balance) * ($this->currency->rateFrom($card->currency) ?? 0), 4));
    }
}
