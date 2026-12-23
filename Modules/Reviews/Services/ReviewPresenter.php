<?php

namespace Modules\Reviews\Services;

use Modules\Reviews\Enums\RatingAspect;
use Modules\Reviews\Models\Review;
use Modules\Reviews\Models\ReviewMedia;

class ReviewPresenter
{
    /**
     * @param  string  $mediaUrl  Where this reader may open photos and videos: the shop or the admin.
     * @return array<string, mixed>
     */
    public function present(Review $review, string $mediaUrl): array
    {
        return [
            ...$review->only(['id', 'name', 'rating', 'body', 'reply']),
            'product' => $review->product->only(['name', 'slug']),
            'variant' => $review->variant_title,
            'isVerified' => $review->order_item_id !== null,
            'createdAt' => $review->created_at->toIso8601String(),
            'aspects' => $this->aspects($review),
            'media' => $review->media->map(fn (ReviewMedia $media): array => [
                ...$media->only(['id', 'type']),
                'url' => "{$mediaUrl}/{$media->id}",
            ])->all(),
        ];
    }

    /** @return list<array{label: string, rating: int}> */
    private function aspects(Review $review): array
    {
        return collect(RatingAspect::cases())
            ->filter(fn (RatingAspect $aspect): bool => isset($review->aspects[$aspect->value]))
            ->map(fn (RatingAspect $aspect): array => ['label' => $aspect->label(), 'rating' => $review->aspects[$aspect->value]])
            ->values()->all();
    }
}
