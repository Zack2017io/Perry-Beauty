<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Http\Controllers\AuditEventController;
use Modules\Core\Http\Controllers\HomeController;
use Modules\Core\Http\Controllers\MessageController;
use Modules\Core\Http\Controllers\RoleController;
use Modules\Core\Http\Controllers\SecurityController;
use Modules\Core\Http\Controllers\StoreSettingsController;
use Modules\Core\Http\Controllers\UserController;
use Modules\Core\Http\Controllers\UserTwoFactorController;
use Modules\Core\Http\Middleware\EnsureTwoFactorIsConfirmed;

// The one page that must open before two-factor is on, because users set it up here.
Route::get('security', SecurityController::class)
    ->withoutMiddleware(EnsureTwoFactorIsConfirmed::class)->middleware('password.confirm')->name('security');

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

Route::middleware('can:'.CorePermission::ManageMessages->value)->group(function () {
    Route::get('messages', [MessageController::class, 'edit'])->name('messages.edit');
    Route::put('messages', [MessageController::class, 'update'])->name('messages.update');
});
