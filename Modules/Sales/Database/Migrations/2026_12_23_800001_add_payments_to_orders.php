<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('cart_id')->nullable()->index()->comment('The bag it came from, emptied once it is paid')->constrained()->nullOnDelete();
            $table->string('payment_session_id')->nullable()->comment('The Stripe payment page');
            $table->string('payment_id')->nullable()->comment('The Stripe payment, set once it is paid');
            $table->decimal('refunded_total', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cart_id');
            $table->dropColumn(['payment_session_id', 'payment_id', 'refunded_total']);
        });
    }
};
