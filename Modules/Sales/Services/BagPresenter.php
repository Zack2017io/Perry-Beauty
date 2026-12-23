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
    public function __construct(private readonly PublicFiles $files) {}

    /**
     * @param  Collection<int, BagLine>  $lines
     * @return array{lines: list<array<string, mixed>>, subtotal: string, discount: array<string, mixed>, isReady: bool}
     */
    public function present(Collection $lines, BagDiscount $discount): array
    {
        $good = $lines->whereNull('problem');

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
            'isReady' => $lines->isNotEmpty() && $good->count() === $lines->count(),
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
