<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique()->comment('Kept in a cookie, so a bag works without an account');
            $table->timestamps();
            $table->index('updated_at');
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->index()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['cart_id', 'product_variant_id']);
        });

        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->jsonb('countries')->comment('Two-letter codes. A country is in one zone at most');
            $table->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 12, 2);
            $table->decimal('free_from', 12, 2)->nullable()->comment('Order amount from which this rate is free');
            $table->string('delivery_estimate')->nullable();
            $table->timestamps();
        });

        // Orders keep their own copy of names, prices and address, so later edits never change them.
        Schema::create('orders', function (Blueprint $table) {
            $table->id()->startingValue(1001);
            $table->string('token', 40)->unique()->comment('Lets a guest open their order page');
            $table->foreignId('customer_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('status')->index();
            $table->string('email')->index();
            $table->jsonb('address');
            $table->char('currency', 3);
            $table->decimal('subtotal', 12, 2);
            $table->string('shipping_name');
            $table->decimal('shipping_price', 12, 2);
            $table->decimal('total', 12, 2);
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->index()->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->string('variant_title');
            $table->string('sku', 64);
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('total', 12, 2);
            $table->jsonb('stock_taken')->comment('Quantity by location, put back if the order is cancelled');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_zones');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
