<?php

use Illuminate\Support\Facades\Route;
use Modules\Reviews\Http\Controllers\ReviewController;

Route::get('reviews', [ReviewController::class, 'index'])->name('reviews');
Route::get('reviews/search', [ReviewController::class, 'search'])->middleware('throttle:120,1,review-search')->name('reviews.search');
Route::get('reviews/media/{media}', [ReviewController::class, 'media'])->whereNumber('media')->name('reviews.media');

Route::middleware('customer')->group(function () {
    Route::post('reviews/{review}/vote', [ReviewController::class, 'vote'])->middleware('throttle:60,1,review-vote')->name('reviews.vote');
    Route::get('products/{slug}/review', [ReviewController::class, 'createFromProduct'])->name('reviews.product');
    Route::post('products/{slug}/review', [ReviewController::class, 'storeFromProduct'])->middleware('throttle:10,1,review');
});

Route::get('orders/{token}/review/{item}', [ReviewController::class, 'createFromOrder'])->whereNumber('item')->name('reviews.order');
Route::post('orders/{token}/review/{item}', [ReviewController::class, 'storeFromOrder'])->whereNumber('item')->middleware('throttle:10,1,review');
