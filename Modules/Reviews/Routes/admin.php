<?php

use Illuminate\Support\Facades\Route;
use Modules\Reviews\Enums\ReviewPermission;
use Modules\Reviews\Http\Controllers\Admin\ReviewModerationController;

Route::middleware('can:'.ReviewPermission::ModerateReviews->value)->prefix('reviews')->name('reviews.')->group(function () {
    Route::get('/', [ReviewModerationController::class, 'index'])->name('index');
    Route::get('media/{media}', [ReviewModerationController::class, 'media'])->name('media');
    Route::get('{review}', [ReviewModerationController::class, 'show'])->name('show');
    Route::put('{review}', [ReviewModerationController::class, 'update'])->name('update');
    Route::put('{review}/reply', [ReviewModerationController::class, 'reply'])->name('reply');
});
