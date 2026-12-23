<?php

use Illuminate\Support\Facades\Route;
use Modules\Support\Enums\SupportPermission;
use Modules\Support\Http\Controllers\Admin\TicketController;

Route::prefix('tickets')->name('tickets.')->group(function () {
    Route::middleware('can:'.SupportPermission::ViewTickets->value)->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::get('export', [TicketController::class, 'export'])->name('export');
        Route::get('{ticket}', [TicketController::class, 'show'])->name('show');
        Route::get('{ticket}/files/{file}', [TicketController::class, 'file'])->whereNumber('file')->name('file');
    });

    Route::middleware('can:'.SupportPermission::ManageTickets->value)->group(function () {
        Route::put('{ticket}', [TicketController::class, 'update'])->name('update');
        Route::post('{ticket}/messages', [TicketController::class, 'answer'])->name('answer');
    });
});
