<?php

namespace Modules\Reviews\Repositories;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\Enums\ProductStatus;
use Modules\Reviews\DTOs\ReviewFilters;
use Modules\Reviews\Enums\ReviewStatus;
use Modules\Reviews\Models\Review;
use Modules\Reviews\Models\ReviewMedia;

/**
 * Reviews shoppers may see: published, of products that are on sale.
 */
class ReviewRepository
{
    private const PER_PAGE = 10;

    /** @return Paginator<int, Review> */
    public function paginate(ReviewFilters $filters, ?int $customerId): Paginator
    {
        return $this->published($filters->product)
            ->with('media', 'product:id,name,slug')
            ->withCount(['voters', 'voters as voted' => fn (Builder $query) => $query->whereKey($customerId ?? 0)])
            ->when($filters->rating, fn (Builder $query, int $rating) => $query->where('rating', $rating))
            ->when($filters->variant, fn (Builder $query, string $variant) => $query->where('variant_title', $variant))
            ->when($filters->withMedia, fn (Builder $query) => $query->has('media'))
            ->when($filters->mostHelpfulFirst, fn (Builder $query) => $query->orderByDesc('voters_count'))
            ->latest('id')->simplePaginate(self::PER_PAGE);
    }

    /** @return array{count: int, average: float, distribution: array<int, int>, variants: list<string>} */
    public function summary(?string $productSlug): array
    {
        $counts = $this->published($productSlug)->groupBy('rating')->selectRaw('rating, count(*) as total')->pluck('total', 'rating');
        $count = (int) $counts->sum();

        return [
            'count' => $count,
            'average' => $count ? round($counts->map(fn (int $total, int $rating): int => $total * $rating)->sum() / $count, 1) : 0.0,
            'distribution' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $rating): array => [$rating => (int) $counts->get($rating, 0)])->all(),
            'variants' => $productSlug ? $this->published($productSlug)->whereNotNull('variant_title')->distinct()->orderBy('variant_title')->pluck('variant_title')->all() : [],
        ];
    }

    /** @return Collection<int, ReviewMedia> */
    public function latestPhotos(int $limit): Collection
    {
        return ReviewMedia::query()->where('type', 'photo')->with('review.product:id,name,slug')
            ->whereIn('review_id', $this->published(null)->select('id'))->latest('id')->limit($limit)->get();
    }

    public function findPublishedMedia(int $id): ReviewMedia
    {
        return ReviewMedia::query()->whereRelation('review', 'status', ReviewStatus::Published)->findOrFail($id);
    }

    /** @return Builder<Review> */
    private function published(?string $productSlug): Builder
    {
        return Review::query()->where('status', ReviewStatus::Published)
            ->whereHas('product', fn (Builder $product) => $product->where('status', ProductStatus::Active)
                ->when($productSlug, fn (Builder $query, string $slug) => $query->where('slug', $slug)));
    }
}
