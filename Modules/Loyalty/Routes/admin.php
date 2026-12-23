<?php

use Illuminate\Support\Facades\Route;
use Modules\Loyalty\Enums\LoyaltyPermission;
use Modules\Loyalty\Http\Controllers\Admin\CustomerPointsController;
use Modules\Loyalty\Http\Controllers\Admin\LoyaltyProgramController;

Route::middleware('can:'.LoyaltyPermission::ManageProgram->value)->group(function () {
    Route::get('loyalty', [LoyaltyProgramController::class, 'edit'])->name('loyalty.edit');
    Route::put('loyalty', [LoyaltyProgramController::class, 'update'])->name('loyalty.update');
});

Route::middleware('can:'.LoyaltyPermission::ManagePoints->value)->group(function () {
    Route::get('customers/{customer}/points', [CustomerPointsController::class, 'show'])->name('loyalty.customer');
    Route::post('customers/{customer}/points', [CustomerPointsController::class, 'store'])->name('loyalty.customer.adjust');
});
