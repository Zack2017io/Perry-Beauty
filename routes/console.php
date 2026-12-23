<?php

use Illuminate\Support\Facades\Schedule;
use Modules\Sales\Models\Cart;

Schedule::command('model:prune', ['--model' => [Cart::class]])->daily();
