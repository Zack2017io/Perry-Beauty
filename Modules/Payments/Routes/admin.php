<?php

use Illuminate\Support\Facades\Route;
use Modules\Payments\Enums\PaymentPermission;
use Modules\Payments\Http\Controllers\Admin\PaymentSettingsController;

Route::middleware(['can:'.PaymentPermission::ManagePayments->value, 'password.confirm'])->group(function () {
    Route::get('payments', [PaymentSettingsController::class, 'edit'])->name('payments.edit');
    Route::put('payments', [PaymentSettingsController::class, 'update'])->middleware('throttle:10,1,payments')->name('payments.update');
});
