<?php

use Illuminate\Support\Facades\Route;
use Modules\Inventory\Enums\InventoryPermission;
use Modules\Inventory\Http\Controllers\StockController;
use Modules\Inventory\Http\Controllers\StockLocationController;

// Before "stock/{variant}", which would otherwise match "locations".
Route::resource('stock/locations', StockLocationController::class)->only(['index', 'store', 'update', 'destroy'])
    ->names('stock.locations')->middleware('can:'.InventoryPermission::ManageLocations->value);

Route::get('stock', [StockController::class, 'index'])->can(InventoryPermission::ViewStock)->name('stock.index');
Route::get('stock/{variant}', [StockController::class, 'show'])->can(InventoryPermission::ViewStock)->name('stock.show');
Route::put('stock/{variant}', [StockController::class, 'update'])->can(InventoryPermission::AdjustStock)->name('stock.update');
