<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_cards', function (Blueprint $table): void {
            $table->id();
            $table->text('code')->comment('Encrypted, so it can be emailed again');
            $table->char('code_hash', 64)->unique()->comment('To find a card by the code a shopper types');
            $table->char('last_four', 4)->index();
            $table->char('currency', 3);
            $table->decimal('initial_value', 12, 2);
            $table->decimal('balance', 12, 2);
            $table->string('email')->index();
            $table->foreignId('order_id')->nullable()->index()->constrained()->nullOnDelete()->comment('The order that bought it');
            $table->boolean('is_active')->default(true);
            $table->date('expires_on')->nullable()->comment('The last day it works');
            $table->timestamps();
        });

        Schema::table('carts', fn (Blueprint $table) => $table->foreignId('gift_card_id')->nullable()->index()->constrained()->nullOnDelete());

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('gift_card_id')->nullable()->index()->constrained()->comment('The card that paid for it');
            $table->decimal('gift_card_total', 12, 2)->default(0)->comment('What the card paid, in the order\'s currency');
            $table->decimal('gift_card_taken', 12, 2)->default(0)->comment('The same in the card\'s currency');
            $table->decimal('gift_card_refunded', 12, 2)->default(0)->comment('In the order\'s currency');
            $table->string('tax_calculation_id')->nullable()->comment('Set when we asked Stripe for the tax, because a gift card pays');
            $table->string('tax_transaction_id')->nullable()->comment('That tax in the reports of Stripe Tax');
        });

        Schema::table('order_items', fn (Blueprint $table) => $table->boolean('is_gift_card')->default(false));
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('is_gift_card'));
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('gift_card_id');
            $table->dropColumn(['gift_card_total', 'gift_card_taken', 'gift_card_refunded', 'tax_calculation_id', 'tax_transaction_id']);
        });
        Schema::table('carts', fn (Blueprint $table) => $table->dropConstrainedForeignId('gift_card_id'));
        Schema::dropIfExists('gift_cards');
    }
};
