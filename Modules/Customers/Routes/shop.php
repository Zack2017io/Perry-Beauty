<?php

use Illuminate\Support\Facades\Route;
use Modules\Customers\Http\Controllers\AccountController;
use Modules\Customers\Http\Controllers\AddressController;
use Modules\Customers\Http\Controllers\PasswordController;
use Modules\Customers\Http\Controllers\SessionController;

Route::prefix('account')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('account.login');
    Route::get('register', [SessionController::class, 'register'])->name('account.register');
    Route::get('forgot-password', [PasswordController::class, 'request'])->name('account.password.request');
    Route::get('reset-password/{token}', [PasswordController::class, 'edit'])->name('account.password.reset');

    Route::middleware('throttle:customer-sign-in')->group(function () {
        Route::post('login', [SessionController::class, 'store']);
        Route::post('register', [SessionController::class, 'storeRegistration']);
        Route::post('forgot-password', [PasswordController::class, 'email']);
        Route::post('reset-password', [PasswordController::class, 'update']);
    });

    Route::middleware('customer')->group(function () {
        Route::get('/', [AccountController::class, 'show'])->name('account');
        Route::put('/', [AccountController::class, 'update'])->middleware('throttle:10,1,account');
        Route::post('logout', [SessionController::class, 'destroy'])->name('account.logout');
        Route::resource('addresses', AddressController::class)->except(['index', 'show'])->names('account.addresses');
    });
});
