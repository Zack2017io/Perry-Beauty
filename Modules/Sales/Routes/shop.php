<?php

use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\BagController;
use Modules\Sales\Http\Controllers\BagDiscountController;
use Modules\Sales\Http\Controllers\BagGiftCardController;
use Modules\Sales\Http\Controllers\BagItemsController;
use Modules\Sales\Http\Controllers\CheckoutController;
use Modules\Sales\Http\Controllers\CustomerOrderController;
use Modules\Sales\Http\Middleware\EnsureCheckoutIsOpen;

Route::get('bag', [BagController::class, 'show'])->name('bag');
// Limited, so nobody can guess codes by trying many.
Route::post('bag/discount', [BagDiscountController::class, 'store'])->middleware('throttle:10,1,discount')->name('bag.discount');
Route::delete('bag/discount', [BagDiscountController::class, 'destroy']);
Route::delete('bag/gift-card', BagGiftCardController::class);
Route::middleware('throttle:60,1,bag')->group(function () {
    Route::post('bag/items', [BagItemsController::class, 'store'])->name('bag.items');
    Route::post('orders/{token}/again', [BagItemsController::class, 'again'])->name('order.again');
    Route::post('bag/{variant}', [BagController::class, 'store'])->name('bag.add');
    Route::put('bag/{variant}', [BagController::class, 'update'])->name('bag.update');
    Route::delete('bag/{variant}', [BagController::class, 'destroy'])->name('bag.remove');
});

Route::middleware(EnsureCheckoutIsOpen::class)->group(function () {
    Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout');
});

Route::get('orders/{token}', [CustomerOrderController::class, 'show'])->name('order');
Route::get('account/orders', [CustomerOrderController::class, 'index'])->middleware('customer')->name('account.orders');
