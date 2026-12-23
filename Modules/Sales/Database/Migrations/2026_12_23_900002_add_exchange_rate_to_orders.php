<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->char('base_currency', 3)->nullable()->comment('The store\'s own currency when it was ordered');
            $table->decimal('exchange_rate', 20, 10)->default(1)->comment('What one unit of the base currency cost in the order\'s currency');
        });
        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('base_price', 12, 2)->nullable()->comment('The price in the base currency. A fixed price does not follow the exchange rate');
        });

        // Until now every order was in the store's own currency.
        DB::table('orders')->update(['base_currency' => DB::raw('currency')]);
        DB::table('order_items')->update(['base_price' => DB::raw('price')]);
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['base_currency', 'exchange_rate']));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('base_price'));
    }
};
