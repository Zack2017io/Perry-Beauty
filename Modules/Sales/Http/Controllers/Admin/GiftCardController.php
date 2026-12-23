<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\Notify;
use Modules\Core\Services\StoreSettings;
use Modules\Core\Support\Like;
use Modules\Sales\Models\GiftCard;
use Modules\Sales\Models\Order;
use Modules\Sales\Services\GiftCards;

class GiftCardController
{
    public function __construct(private readonly GiftCards $giftCards) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/gift-cards/Index', [
            'search' => $search,
            'cards' => GiftCard::query()
                ->when($search !== '', fn ($query) => $query->whereAny(['last_four', 'email'], 'ilike', Like::contains($search)))
                ->latest('id')->paginate(50)->withQueryString()
                ->through($this->present(...)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/gift-cards/Create');
    }

    public function store(Request $request, StoreSettings $settings): RedirectResponse
    {
        $values = $request->validate([
            'value' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);
        $card = $this->giftCards->issue($values['value'], $settings->get('default_currency'), $values['email']);
        $this->giftCards->send($card->newCollection([$card]));
        Notify::success("The gift card was sent to {$card->email}.");

        return to_route('admin.gift-cards.edit', $card);
    }

    public function edit(GiftCard $card): Response
    {
        return Inertia::render('admin/gift-cards/Edit', [
            'card' => $this->present($card),
            'payments' => $card->payments()->latest('id')->get()
                ->map(fn (Order $order): array => $order->only(['id', 'status', 'currency', 'gift_card_total', 'gift_card_refunded'])),
        ]);
    }

    public function update(Request $request, GiftCard $card): RedirectResponse
    {
        $this->giftCards->update($card, $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'expires_on' => ['present', 'nullable', 'date_format:Y-m-d', 'before:2200-01-01'],
        ]));
        Notify::success('The gift card was saved.');

        return to_route('admin.gift-cards.edit', $card);
    }

    public function send(GiftCard $card): RedirectResponse
    {
        $this->giftCards->send($card->newCollection([$card]));
        Notify::success("The gift card was sent to {$card->email}.");

        return back();
    }

    /** @return array<string, mixed> */
    private function present(GiftCard $card): array
    {
        return [
            ...$card->only(['id', 'last_four', 'currency', 'initial_value', 'balance', 'email', 'order_id', 'is_active']),
            'expires_on' => $card->expires_on?->toDateString(),
            'isExpired' => $card->isExpired(),
        ];
    }
}
