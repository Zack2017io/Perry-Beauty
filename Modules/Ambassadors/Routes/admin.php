<?php

use Illuminate\Support\Facades\Route;
use Modules\Ambassadors\Enums\AmbassadorPermission;
use Modules\Ambassadors\Http\Controllers\Admin\AmbassadorController;
use Modules\Ambassadors\Http\Controllers\Admin\AmbassadorProgramController;

Route::prefix('ambassadors')->name('ambassadors.')->group(function () {
    Route::middleware('can:'.AmbassadorPermission::ManageProgram->value)->group(function () {
        Route::get('program', [AmbassadorProgramController::class, 'edit'])->name('program');
        Route::put('program', [AmbassadorProgramController::class, 'update']);
        Route::post('assets', [AmbassadorProgramController::class, 'storeAsset'])->name('assets.store');
        Route::delete('assets/{asset}', [AmbassadorProgramController::class, 'destroyAsset'])->name('assets.destroy');
    });

    Route::middleware('can:'.AmbassadorPermission::ManageAmbassadors->value)->group(function () {
        Route::get('/', [AmbassadorController::class, 'index'])->name('index');
        Route::get('{ambassador}', [AmbassadorController::class, 'show'])->name('show');
        Route::put('{ambassador}', [AmbassadorController::class, 'update'])->name('update');
        Route::delete('{ambassador}', [AmbassadorController::class, 'destroy'])->name('destroy');
        Route::post('{ambassador}/payouts', [AmbassadorController::class, 'pay'])->can(AmbassadorPermission::PayAmbassadors)->name('pay');
    });
});
