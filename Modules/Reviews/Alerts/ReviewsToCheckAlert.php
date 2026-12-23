<?php

namespace Modules\Reviews\Alerts;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Core\Contracts\AdminAlert;
use Modules\Reviews\Enums\ReviewPermission;
use Modules\Reviews\Enums\ReviewStatus;
use Modules\Reviews\Models\Review;

class ReviewsToCheckAlert implements AdminAlert
{
    public function for(User $user): ?array
    {
        if (! $user->can(ReviewPermission::ModerateReviews) || ! $count = Review::query()->where('status', ReviewStatus::Pending)->count()) {
            return null;
        }

        return ['message' => $count.' '.Str::plural('review', $count).' to check', 'href' => route('admin.reviews.index', absolute: false)];
    }
}
