<?php

use Illuminate\Support\Facades\Route;
use Modules\Loyalty\Http\Controllers\RewardController;

Route::middleware('customer')->group(function () {
    Route::get('account/rewards', [RewardController::class, 'index'])->name('account.rewards');
    Route::post('account/rewards', [RewardController::class, 'store'])->middleware('throttle:10,1,rewards');
});
