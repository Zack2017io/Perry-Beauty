<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->comment('Shoppers see it');
            $table->string('code', 40)->nullable()->unique()->comment('Without a code it is applied automatically');
            $table->string('kind');
            $table->decimal('value', 12, 2)->nullable()->comment('A percentage, or an amount in the store\'s own currency');
            $table->jsonb('product_ids')->comment('With collection_ids: what it applies to. Both empty means everything');
            $table->jsonb('collection_ids');
            $table->decimal('minimum_subtotal', 12, 2)->nullable()->comment('In the store\'s own currency');
            $table->unsignedInteger('minimum_quantity')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->boolean('once_per_customer')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::table('carts', fn (Blueprint $table) => $table->string('discount_code', 40)->nullable());

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('discount_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('discount_name')->nullable()->comment('With the code, if there was one');
            $table->decimal('discount_total', 12, 2)->default(0);
        });

        Schema::table('order_items', fn (Blueprint $table) => $table->decimal('discount', 12, 2)->default(0)->comment('This item\'s part of the discount'));
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('discount'));
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('discount_id');
            $table->dropColumn(['discount_name', 'discount_total']);
        });
        Schema::table('carts', fn (Blueprint $table) => $table->dropColumn('discount_code'));
        Schema::dropIfExists('discounts');
    }
};
