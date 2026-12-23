<?php

namespace Modules\Reviews\Providers;

use Modules\Core\Providers\ModuleServiceProvider;
use Modules\Reviews\Alerts\ReviewsToCheckAlert;
use Modules\Reviews\Services\ReviewPhotos;
use Modules\Storefront\Contracts\CommunityPhotos;

class ReviewsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommunityPhotos::class, ReviewPhotos::class);
        $this->app->tag(ReviewsToCheckAlert::class, 'admin.alerts');
    }

    public function boot(): void
    {
        $this->loadModule(__DIR__.'/..');
    }
}
