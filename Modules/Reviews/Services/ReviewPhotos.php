<?php

namespace Modules\Reviews\Services;

use Modules\Reviews\Models\ReviewMedia;
use Modules\Reviews\Repositories\ReviewRepository;
use Modules\Storefront\Contracts\CommunityPhotos;

class ReviewPhotos implements CommunityPhotos
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    public function latest(int $limit): array
    {
        return $this->reviews->latestPhotos($limit)->map(fn (ReviewMedia $photo): array => [
            'id' => $photo->id,
            'url' => "/reviews/media/{$photo->id}",
            'name' => $photo->review->name,
            'rating' => $photo->review->rating,
            'product' => $photo->review->product->only(['name', 'slug']),
        ])->all();
    }
}
