<?php

use Illuminate\Support\Facades\Route;
use Modules\Ambassadors\Http\Controllers\AmbassadorController;
use Modules\Ambassadors\Http\Controllers\ReferralLinkController;

Route::get('r/{code}', ReferralLinkController::class)->name('referral');
Route::get('ambassadors', [AmbassadorController::class, 'about'])->name('ambassadors');

Route::middleware('customer')->prefix('account/ambassador')->group(function () {
    Route::get('/', [AmbassadorController::class, 'show'])->name('account.ambassador');
    Route::post('/', [AmbassadorController::class, 'store'])->middleware('throttle:5,1,ambassador');
    Route::put('/', [AmbassadorController::class, 'update'])->middleware('throttle:10,1,ambassador-details');
    Route::get('assets/{asset}', [AmbassadorController::class, 'asset'])->name('account.ambassador.asset');
});
