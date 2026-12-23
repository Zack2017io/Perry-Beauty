<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->index()->constrained()->cascadeOnDelete();
            $table->integer('points')->comment('Below zero when points were taken. The balance is the sum');
            $table->string('reason');
            $table->string('note')->nullable()->comment('The customer sees it');
            $table->foreignId('order_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->unsignedInteger('order_points')->nullable()->comment('What the whole order earned, before any refund');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_entries');
    }
};
