<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discounts', fn (Blueprint $table) => $table->foreignId('customer_id')->nullable()->index()->constrained()->cascadeOnDelete()->comment('Set on a code made for one customer, which is left out of the list in the admin'));
    }

    public function down(): void
    {
        Schema::table('discounts', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
    }
};
