<?php

use Illuminate\Support\Facades\Route;
use Modules\Storefront\Http\Controllers\CurrencyController;
use Modules\Storefront\Http\Controllers\ShopController;
use Modules\Storefront\Http\Controllers\ShopProductController;

Route::post('currency', CurrencyController::class)->middleware('throttle:60,1,currency')->name('currency');
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('shades', [ShopController::class, 'shades'])->name('shades');
Route::get('pages/{slug}', [ShopController::class, 'page'])->name('page');
Route::get('products', [ShopProductController::class, 'index'])->name('products');
Route::get('products/{slug}', [ShopProductController::class, 'show'])->name('product');
Route::get('collections', [ShopProductController::class, 'collections'])->name('collections');
Route::get('collections/{slug}', [ShopProductController::class, 'collection'])->name('collection');
Route::get('search/suggestions', [ShopProductController::class, 'suggest'])->middleware('throttle:120,1,suggestions')->name('suggestions');
