<?php

namespace Modules\Sales\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\StoreSettings;
use Modules\Sales\Models\GiftCard;
use Modules\Sales\Models\Order;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Notifications\GiftCardMail;
use Random\Randomizer;

/**
 * Makes gift cards, emails them and switches them off. GiftCardPayments spends them.
 */
class GiftCards
{
    /** Without letters and numbers that look alike. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly StoreSettings $settings) {}

    public function issue(string $value, string $currency, string $email, ?Order $order = null): GiftCard
    {
        return DB::transaction(function () use ($value, $currency, $email, $order): GiftCard {
            $code = implode('-', str_split((new Randomizer)->getBytesFromString(self::ALPHABET, 16), 4));
            $months = $this->settings->get('gift_card_months');

            $card = GiftCard::query()->create([
                'code' => $code,
                'code_hash' => $this->hash($code),
                'last_four' => substr($code, -4),
                'currency' => $currency,
                'initial_value' => $value,
                'balance' => $value,
                'email' => $email,
                'order_id' => $order?->id,
                'is_active' => true,
                'expires_on' => $months ? now()->addMonthsNoOverflow($months) : null,
            ]);

            AuditEvent::record('gift_card.issued', $card, ['after' => $card->only(['last_four', 'currency', 'initial_value', 'email', 'order_id'])]);

            return $card;
        });
    }

    /** One card for each gift card in a paid order. */
    public function issueFor(Order $order): void
    {
        $order->items->where('is_gift_card', true)->each(function (OrderItem $item) use ($order): void {
            for ($number = 0; $number < $item->quantity; $number++) {
                $this->issue($item->base_price, $order->base_currency, $order->email, $order);
            }
        });
    }

    public function find(string $code): ?GiftCard
    {
        return GiftCard::query()->where('code_hash', $this->hash($code))->first();
    }

    /** @param  Collection<int, GiftCard>  $cards  Cards for the same person. */
    public function send(Collection $cards): void
    {
        if ($cards->isNotEmpty()) {
            Notification::route('mail', $cards->first()->email)->notify(new GiftCardMail($cards));
        }
    }

    /** @param  array{email: string, is_active: bool, expires_on: ?string}  $values */
    public function update(GiftCard $card, array $values): void
    {
        DB::transaction(function () use ($card, $values): void {
            $before = $card->only(array_keys($values));
            $card->update($values);

            AuditEvent::record('gift_card.updated', $card, ['before' => $before, 'after' => $card->only(array_keys($values))]);
        });
    }

    /** Before the money for them goes back. Call it inside a transaction. */
    public function switchOffFor(Order $order): void
    {
        $cards = GiftCard::query()->where('order_id', $order->id)->lockForUpdate()->get();

        if ($cards->contains(fn (GiftCard $card): bool => $card->balance !== $card->initial_value)) {
            throw ValidationException::withMessages(['refund' => 'A gift card from this order was already used, so not everything can be refunded.']);
        }

        $cards->where('is_active', true)->each(fn (GiftCard $card) => $this->update($card, ['is_active' => false]));
    }

    /** The code is too random to guess, so a plain hash is enough. */
    private function hash(string $code): string
    {
        return hash('sha256', preg_replace('/[^A-Z0-9]/', '', strtoupper($code)));
    }
}
