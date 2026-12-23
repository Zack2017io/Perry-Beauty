<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Collection;
use Modules\Catalog\Models\ProductVariant;
use Modules\Core\Services\PublicFiles;
use Modules\Core\Support\Money;
use Modules\Sales\DTOs\BagDiscount;
use Modules\Sales\DTOs\BagLine;

class BagPresenter
{
    public function __construct(
        private readonly Bag $bag,
        private readonly PublicFiles $files,
    ) {}

    /**
     * @param  Collection<int, BagLine>  $lines
     * @param  array<string, mixed>|null  $giftCard  From GiftCardPayments::forBag().
     * @return array{lines: list<array<string, mixed>>, subtotal: string, discount: array<string, mixed>, giftCard: ?array<string, mixed>, giftCardsTotal: string, isByEmail: bool, problem: ?string, isReady: bool}
     */
    public function present(Collection $lines, BagDiscount $discount, ?array $giftCard): array
    {
        $good = $lines->whereNull('problem');
        $problem = $this->bag->orderProblem($good);

        return [
            'lines' => $lines->map($this->line(...))->values()->all(),
            'subtotal' => Money::amount($good->sum(fn (BagLine $line): int => $line->totalCents())),
            'discount' => [
                'label' => $discount->applied?->label(),
                'amount' => Money::amount($discount->cents()),
                'freesDelivery' => $discount->freesDelivery(),
                'code' => $discount->code,
                'problem' => $discount->problem,
            ],
            'giftCard' => $giftCard,
            'giftCardsTotal' => Money::amount($good->filter->isGiftCard()->sum(fn (BagLine $line): int => $line->totalCents())),
            'isByEmail' => $lines->isNotEmpty() && $lines->every->isGiftCard(),
            'problem' => $problem,
            'isReady' => $lines->isNotEmpty() && $good->count() === $lines->count() && ! $problem,
        ];
    }

    /** @return array<string, mixed> */
    private function line(BagLine $line): array
    {
        return [
            'variantId' => $line->variant->id,
            'name' => $line->variant->product->name,
            'slug' => $line->variant->product->slug,
            'title' => $line->variant->title,
            'photoUrl' => $this->photoUrl($line->variant),
            'quantity' => $line->quantity,
            'total' => Money::amount($line->totalCents()),
            'problem' => $line->problem,
        ];
    }

    /** The photo of the chosen shade, or the main one. */
    private function photoUrl(ProductVariant $variant): ?string
    {
        $photos = $variant->product->photos;
        $photo = $photos->first(fn ($photo): bool => $variant->optionValues->contains($photo->product_option_value_id)) ?? $photos->first();

        return $this->files->url($photo?->path);
    }
}
