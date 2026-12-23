<?php

namespace Modules\Reviews\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\Models\Product;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Services\CustomerMedia;
use Modules\Customers\Models\Customer;
use Modules\Reviews\DTOs\ReviewSubject;
use Modules\Reviews\Enums\RejectReason;
use Modules\Reviews\Enums\ReviewStatus;
use Modules\Reviews\Models\Review;

class ReviewService
{
    public function __construct(
        private readonly CustomerMedia $media,
        private readonly ReviewSubjects $subjects,
    ) {}

    /**
     * Saves a review for checking. Nothing is public until it is published.
     *
     * @param  array{name: string, rating: int, aspects: array<string, int>, body: string}  $values
     * @param  list<UploadedFile>  $files
     */
    public function submit(ReviewSubject $subject, array $values, array $files): void
    {
        DB::transaction(function () use ($subject, $values, $files): void {
            // Makes a double click wait, so the check below sees the first review.
            Product::query()->whereKey($subject->product->id)->lockForUpdate()->first();

            if ($this->subjects->isReviewed($subject)) {
                throw ValidationException::withMessages(['body' => 'You have already reviewed this product.']);
            }

            $review = Review::query()->create([
                ...$values,
                'product_id' => $subject->product->id,
                'order_item_id' => $subject->purchase?->id,
                'customer_id' => $subject->customerId,
                'variant_title' => $subject->purchase?->variant_title,
                'status' => ReviewStatus::Pending,
            ]);

            $review->media()->createMany($this->media->store($files, "reviews/{$review->id}"));
        });
    }

    public function publish(Review $review): void
    {
        $this->decide($review, ReviewStatus::Published, null);
    }

    public function reject(Review $review, RejectReason $reason): void
    {
        $this->decide($review, ReviewStatus::Rejected, $reason);
    }

    public function reply(Review $review, ?string $reply): void
    {
        DB::transaction(function () use ($review, $reply): void {
            $before = $review->reply;
            $review->update(['reply' => $reply, 'replied_at' => $reply ? now() : null]);

            AuditEvent::record('review.replied', $review, ['before' => ['reply' => $before], 'after' => ['reply' => $reply]]);
        });
    }

    /** Marks the review helpful, or takes the vote back. */
    public function toggleVote(Review $review, Customer $customer): void
    {
        $review->voters()->toggle($customer);
    }

    private function decide(Review $review, ReviewStatus $status, ?RejectReason $reason): void
    {
        DB::transaction(function () use ($review, $status, $reason): void {
            $before = $review->only(['status', 'reject_reason']);
            $review->update(['status' => $status, 'reject_reason' => $reason]);
            $this->updateRating($review->product_id);

            AuditEvent::record('review.moderated', $review, ['before' => $before, 'after' => $review->only(['status', 'reject_reason'])]);
        });
    }

    private function updateRating(int $productId): void
    {
        // Two decisions at once would otherwise each miss the other's review.
        Product::query()->whereKey($productId)->lockForUpdate()->first();
        $published = Review::query()->where(['product_id' => $productId, 'status' => ReviewStatus::Published]);

        Product::query()->whereKey($productId)->update([
            'rating_average' => $published->avg('rating'),
            'rating_count' => $published->count(),
        ]);
    }
}
