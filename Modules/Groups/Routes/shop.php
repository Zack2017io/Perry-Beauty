<?php

use Illuminate\Support\Facades\Route;
use Modules\Groups\Http\Controllers\GroupController;
use Modules\Groups\Http\Controllers\OrderFormController;

Route::get('groups/{group:slug}', [GroupController::class, 'about'])->name('group');

Route::middleware('customer')->prefix('account')->group(function () {
    Route::get('group', [GroupController::class, 'show'])->name('account.group');
    Route::get('order-form', OrderFormController::class)->name('account.order-form');
    Route::get('groups/{group:slug}', [GroupController::class, 'create'])->name('account.group.apply');
    Route::post('groups/{group:slug}', [GroupController::class, 'store'])->middleware('throttle:5,1,group');
});
