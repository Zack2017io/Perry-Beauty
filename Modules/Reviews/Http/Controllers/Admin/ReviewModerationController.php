<?php

namespace Modules\Reviews\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\CustomerMedia;
use Modules\Core\Services\Notify;
use Modules\Reviews\Enums\RejectReason;
use Modules\Reviews\Enums\ReviewStatus;
use Modules\Reviews\Http\Requests\ModerationRequest;
use Modules\Reviews\Models\Review;
use Modules\Reviews\Models\ReviewMedia;
use Modules\Reviews\Services\ReviewPresenter;
use Modules\Reviews\Services\ReviewService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReviewModerationController
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request): Response
    {
        $status = $request->enum('status', ReviewStatus::class) ?? ReviewStatus::Pending;

        return Inertia::render('admin/reviews/Index', [
            'status' => $status,
            'reviews' => Review::query()->where('status', $status)->with('product:id,name')->latest('id')
                ->paginate(50)->withQueryString()->through(fn (Review $review): array => [
                    ...$review->only(['id', 'name', 'rating']),
                    'product' => $review->product->name,
                    'createdAt' => $review->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function show(Review $review, ReviewPresenter $presenter): Response
    {
        return Inertia::render('admin/reviews/Show', [
            'review' => [
                ...$presenter->present($review, '/admin/reviews/media'),
                'status' => $review->status,
                'rejectReason' => $review->reject_reason?->label(),
            ],
            'reasons' => array_map(fn (RejectReason $reason): array => ['value' => $reason->value, 'label' => $reason->label()], RejectReason::cases()),
        ]);
    }

    public function update(ModerationRequest $request, Review $review): RedirectResponse
    {
        if ($reason = $request->reason()) {
            $this->reviews->reject($review, $reason);
            Notify::success('The review will not be shown.');
        } else {
            $this->reviews->publish($review);
            Notify::success('The review is now in the shop.');
        }

        return to_route('admin.reviews.show', $review);
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $this->reviews->reply($review, $request->validate(['reply' => ['nullable', 'string', 'max:2000']])['reply']);
        Notify::success('Your reply was saved.');

        return to_route('admin.reviews.show', $review);
    }

    public function media(ReviewMedia $media, CustomerMedia $files): BinaryFileResponse
    {
        return $files->response($media->path);
    }
}
