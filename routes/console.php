<?php

use Illuminate\Support\Facades\Schedule;
use Modules\Core\Services\ExchangeRates;
use Modules\Sales\Models\Cart;
use Modules\Sales\Services\OrderPayments;

Schedule::command('model:prune', ['--model' => [Cart::class]])->daily();
Schedule::call(fn (ExchangeRates $rates) => $rates->refresh())->daily()->name('refresh-exchange-rates');
Schedule::call(fn (OrderPayments $payments) => $payments->syncAll())->everyMinute()->name('check-payments')->withoutOverlapping(10);
