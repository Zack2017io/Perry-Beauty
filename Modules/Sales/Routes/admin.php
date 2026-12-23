<?php

use Illuminate\Support\Facades\Route;
use Modules\Sales\Enums\SalesPermission;
use Modules\Sales\Http\Controllers\Admin\DiscountController;
use Modules\Sales\Http\Controllers\Admin\OrderController;
use Modules\Sales\Http\Controllers\Admin\ShippingZoneController;

Route::get('orders', [OrderController::class, 'index'])->can(SalesPermission::ViewOrders)->name('orders.index');
Route::get('orders/{order}', [OrderController::class, 'show'])->can(SalesPermission::ViewOrders)->name('orders.show');
Route::put('orders/{order}', [OrderController::class, 'update'])->can(SalesPermission::ManageOrders)->name('orders.update');
Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->can(SalesPermission::RefundOrders)->name('orders.refund');

Route::resource('discounts', DiscountController::class)->except('show')
    ->middleware('can:'.SalesPermission::ManageDiscounts->value);

Route::resource('shipping', ShippingZoneController::class)->except('show')->parameters(['shipping' => 'zone'])
    ->middleware('can:'.SalesPermission::ManageShipping->value);
