<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Enums\CatalogPermission;
use Modules\Catalog\Http\Controllers\CollectionController;
use Modules\Catalog\Http\Controllers\ProductController;
use Modules\Catalog\Http\Controllers\ProductOptionsController;
use Modules\Catalog\Http\Controllers\ProductPhotoController;
use Modules\Catalog\Http\Controllers\ProductVariantsController;

Route::get('products', [ProductController::class, 'index'])->can(CatalogPermission::ViewProducts)->name('products.index');

Route::middleware('can:'.CatalogPermission::ManageProducts->value)->group(function () {
    Route::resource('products', ProductController::class)->only(['create', 'store', 'edit', 'update']);
    Route::put('products/{product}/options', ProductOptionsController::class)->name('products.options.update');
    Route::put('products/{product}/variants', ProductVariantsController::class)->name('products.variants.update');
    Route::post('products/{product}/photos', [ProductPhotoController::class, 'store'])->name('products.photos.store');
    Route::put('products/{product}/photos', [ProductPhotoController::class, 'update'])->name('products.photos.update');
    Route::delete('products/{product}/photos/{photo}', [ProductPhotoController::class, 'destroy'])
        ->scopeBindings()->name('products.photos.destroy');
});

Route::resource('collections', CollectionController::class)->except('show')
    ->middleware('can:'.CatalogPermission::ManageCollections->value);
