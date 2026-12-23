<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->comment('Shoppers see it');
            $table->string('slug')->unique();
            $table->text('intro')->nullable();
            $table->boolean('is_open')->default(false)->comment('Whether customers can apply');
            $table->jsonb('questions')->comment('The application form: label, type (text or file) and is_required');
            $table->jsonb('tiers')->comment('quantity and percentage: what comes off from that many of one product');
            $table->unsignedInteger('minimum_quantity')->nullable()->comment('Of each product');
            $table->decimal('minimum_subtotal', 12, 2)->nullable()->comment('Of each order, in the store\'s own currency');
            $table->boolean('allows_discounts')->default(false);
            $table->timestamps();
        });

        Schema::create('group_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->index()->constrained()->cascadeOnDelete();
            $table->jsonb('tiers')->comment('Used instead of those of the group, unless empty');
            $table->unsignedInteger('minimum_quantity')->nullable()->comment('Used instead of that of the group');
            $table->jsonb('prices')->comment('Fixed prices by variant id, in the store\'s own currency');
            $table->timestamps();
            $table->unique(['customer_group_id', 'product_id']);
        });

        Schema::create('group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained()->cascadeOnDelete()->comment('A customer is in one group at a time');
            $table->foreignId('customer_group_id')->index()->constrained()->restrictOnDelete();
            $table->string('status')->index();
            $table->jsonb('answers')->comment('label, type and value; the value of a file is its private path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('group_products');
        Schema::dropIfExists('customer_groups');
    }
};
