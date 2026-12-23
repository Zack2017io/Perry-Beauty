<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_rates', function (Blueprint $table): void {
            $table->jsonb('prices')->default('{}')->comment('Fixed prices by currency code, used instead of converting the price');
            $table->jsonb('free_from_prices')->default('{}')->comment('The same for free_from');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_rates', fn (Blueprint $table) => $table->dropColumn(['prices', 'free_from_prices']));
    }
};
