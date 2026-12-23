<?php

use Illuminate\Support\Facades\Route;
use Modules\Storefront\Enums\StorefrontPermission;
use Modules\Storefront\Http\Controllers\Admin\ContentController;
use Modules\Storefront\Http\Controllers\Admin\HomeSectionController;
use Modules\Storefront\Http\Controllers\Admin\MenuController;
use Modules\Storefront\Http\Controllers\Admin\PageController;

Route::middleware('can:'.StorefrontPermission::ManageContent->value)->prefix('content')->name('content.')->group(function () {
    Route::get('/', ContentController::class)->name('index');
    Route::resource('sections', HomeSectionController::class)->except(['index', 'show']);
    Route::resource('pages', PageController::class)->except(['index', 'show']);
    Route::put('menu', MenuController::class)->name('menu.update');
});
