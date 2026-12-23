<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Http\Controllers\AuditEventController;
use Modules\Core\Http\Controllers\HomeController;
use Modules\Core\Http\Controllers\RoleController;
use Modules\Core\Http\Controllers\SecurityController;
use Modules\Core\Http\Controllers\StoreSettingsController;
use Modules\Core\Http\Controllers\UserController;
use Modules\Core\Http\Controllers\UserTwoFactorController;
use Modules\Core\Http\Middleware\EnsureTwoFactorIsConfirmed;
use Modules\Core\Http\Middleware\EnsureUserIsActive;

Route::prefix('admin')->name('admin.')->middleware(['auth:web', 'auth.session', EnsureUserIsActive::class])->group(function () {
    // Outside the two-factor check, because this is where users set it up.
    Route::get('security', SecurityController::class)->middleware('password.confirm')->name('security');

    Route::middleware(EnsureTwoFactorIsConfirmed::class)->group(function () {
        Route::get('/', HomeController::class)->name('home');

        Route::get('users', [UserController::class, 'index'])->can(CorePermission::ViewUsers)->name('users.index');
        Route::middleware('can:'.CorePermission::ManageUsers->value)->group(function () {
            Route::resource('users', UserController::class)->only(['create', 'store']);
            Route::resource('users', UserController::class)->only(['edit', 'update'])->middleware('can:update,user');
            Route::delete('users/{user}/two-factor', UserTwoFactorController::class)
                ->middleware(['can:update,user', 'password.confirm'])->name('users.two-factor.destroy');
        });

        Route::middleware('can:'.CorePermission::ManageRoles->value)->group(function () {
            Route::resource('roles', RoleController::class)->only(['index', 'create', 'store']);
            Route::resource('roles', RoleController::class)->only(['edit', 'update'])->middleware('can:update,role');
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->can('delete', 'role')->name('roles.destroy');
        });

        Route::get('audit-log', AuditEventController::class)->can(CorePermission::ViewAuditLog)->name('audit-log');

        Route::middleware('can:'.CorePermission::ManageSettings->value)->group(function () {
            Route::get('settings', [StoreSettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [StoreSettingsController::class, 'update'])->name('settings.update');
        });
    });
});
