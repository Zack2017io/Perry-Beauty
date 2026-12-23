<?php

use Illuminate\Support\Facades\Route;
use Modules\Groups\Enums\GroupPermission;
use Modules\Groups\Http\Controllers\Admin\GroupController;
use Modules\Groups\Http\Controllers\Admin\GroupMemberController;

Route::middleware('can:'.GroupPermission::ManageMembers->value)->prefix('group-members')->name('groups.members.')->group(function () {
    Route::get('/', [GroupMemberController::class, 'index'])->name('index');
    Route::get('{member}', [GroupMemberController::class, 'show'])->name('show');
    Route::put('{member}', [GroupMemberController::class, 'update'])->name('update');
    Route::delete('{member}', [GroupMemberController::class, 'destroy'])->name('destroy');
    Route::get('{member}/files/{number}', [GroupMemberController::class, 'file'])->whereNumber('number')->name('file');
});

Route::prefix('groups')->name('groups.')->group(function () {
    Route::middleware('can:'.GroupPermission::ManageGroups->value)->group(function () {
        Route::get('/', [GroupController::class, 'index'])->name('index');
        Route::get('create', [GroupController::class, 'create'])->name('create');
        Route::post('/', [GroupController::class, 'store'])->name('store');
        Route::get('{group}/edit', [GroupController::class, 'edit'])->name('edit');
        Route::put('{group}', [GroupController::class, 'update'])->name('update');
        Route::delete('{group}', [GroupController::class, 'destroy'])->name('destroy');
        Route::get('{group}/products/{product}', [GroupController::class, 'editProduct'])->name('product.edit');
        Route::put('{group}/products/{product}', [GroupController::class, 'updateProduct'])->name('product.update');
    });
});
