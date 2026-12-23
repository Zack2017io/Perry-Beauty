<?php

namespace Modules\Reviews\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\CustomerMedia;
use Modules\Core\Services\Notify;
use Modules\Reviews\DTOs\ReviewFilters;
use Modules\Reviews\DTOs\ReviewSubject;
use Modules\Reviews\Enums\RatingAspect;
use Modules\Reviews\Enums\ReviewStatus;
use Modules\Reviews\Http\Requests\ReviewRequest;
use Modules\Reviews\Models\Review;
use Modules\Reviews\Repositories\ReviewRepository;
use Modules\Reviews\Services\ReviewPresenter;
use Modules\Reviews\Services\ReviewService;
use Modules\Reviews\Services\ReviewSubjects;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReviewController
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ReviewService $reviewService,
        private readonly ReviewSubjects $subjects,
    ) {}

    public function index(): Response
    {
        return Inertia::render('shop/Reviews');
    }

    /** The list on product pages and on the reviews page, loaded after the page itself. */
    public function search(Request $request, ReviewPresenter $presenter): JsonResponse
    {
        $filters = ReviewFilters::fromRequest($request);
        $page = $this->reviews->paginate($filters, $request->user('customer')?->id);

        return response()->json([
            'summary' => $this->reviews->summary($filters->product),
            'reviews' => $page->map(fn (Review $review): array => [
                ...$presenter->present($review, '/reviews/media'),
                'helpfulCount' => $review->voters_count,
                'isVoted' => $review->voted > 0,
            ]),
            'hasMore' => $page->hasMorePages(),
        ]);
    }

    public function media(int $media, CustomerMedia $files): BinaryFileResponse
    {
        return $files->response($this->reviews->findPublishedMedia($media)->path);
    }

    public function vote(Request $request, Review $review): HttpResponse
    {
        abort_unless($review->status === ReviewStatus::Published, 404);
        $this->reviewService->toggleVote($review, $request->user('customer'));

        return response()->noContent();
    }

    public function createFromProduct(Request $request, string $slug): Response
    {
        return $this->form($request, $this->subjects->fromProduct($slug, $request->user('customer')));
    }

    public function storeFromProduct(ReviewRequest $request, string $slug): RedirectResponse
    {
        $this->submit($request, $this->subjects->fromProduct($slug, $request->user('customer')));

        return to_route('shop.product', $slug);
    }

    public function createFromOrder(Request $request, string $token, int $item): Response
    {
        return $this->form($request, $this->subjects->fromOrder($token, $item));
    }

    public function storeFromOrder(ReviewRequest $request, string $token, int $item): RedirectResponse
    {
        $this->submit($request, $this->subjects->fromOrder($token, $item));

        return to_route('shop.order', $token);
    }

    private function form(Request $request, ReviewSubject $subject): Response
    {
        return Inertia::render('shop/ReviewForm', [
            'action' => '/'.$request->path(),
            'product' => $subject->product->name,
            'variant' => $subject->purchase?->variant_title,
            'isReviewed' => $this->subjects->isReviewed($subject),
            'aspects' => RatingAspect::options(),
        ]);
    }

    private function submit(ReviewRequest $request, ReviewSubject $subject): void
    {
        $this->reviewService->submit($subject, $request->values(), $request->file('media') ?? []);
        Notify::success('Thank you. Your review will appear once we have checked it.');
    }
}
