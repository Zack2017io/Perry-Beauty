<?php

use Illuminate\Support\Facades\Route;
use Modules\Customers\Enums\CustomerPermission;
use Modules\Customers\Http\Controllers\Admin\CustomerController;

Route::get('customers', CustomerController::class)->can(CustomerPermission::ViewCustomers)->name('customers.index');
