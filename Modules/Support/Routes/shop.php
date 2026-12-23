<?php

use Illuminate\Support\Facades\Route;
use Modules\Support\Http\Controllers\HelpController;

Route::get('help', [HelpController::class, 'create'])->name('help');
Route::post('help', [HelpController::class, 'store'])->middleware('throttle:5,1,ticket');
Route::get('help/{ticket:token}', [HelpController::class, 'show'])->name('help.show');
Route::post('help/{ticket:token}', [HelpController::class, 'reply'])->middleware('throttle:10,1,ticket-reply');
Route::get('help/{ticket:token}/files/{file}', [HelpController::class, 'file'])->whereNumber('file')->name('help.file');
