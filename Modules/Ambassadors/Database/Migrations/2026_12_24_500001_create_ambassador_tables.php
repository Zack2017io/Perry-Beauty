<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ambassadors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status')->index();
            $table->text('profiles')->comment('Links to their social media, as typed');
            $table->text('about');
            $table->string('code', 40)->nullable()->unique()->comment('Ends their link, and is their discount code if they have one');
            $table->foreignId('discount_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->decimal('commission_percentage', 5, 2)->nullable()->comment('Only when it differs from the program');
            $table->text('payout_details')->nullable()->comment('Encrypted. Where they want their money');
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ambassador_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('via')->comment('code or link');
            $table->decimal('percentage', 5, 2)->comment('The commission agreed when the order was made');
            $table->decimal('commission', 12, 2)->nullable()->comment('On the whole order, before any refund. Set once it is shipped');
            $table->timestamps();
        });

        Schema::create('ambassador_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ambassador_id')->index()->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('reference')->nullable()->comment('The ambassador sees it');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at');
        });

        Schema::create('commission_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ambassador_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('referral_id')->index()->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2)->comment('Below zero after a refund');
            $table->char('currency', 3);
            $table->foreignId('payout_id')->nullable()->index()->constrained('ambassador_payouts')->restrictOnDelete()->comment('Empty until it is paid out');
            $table->timestamp('created_at');
        });

        Schema::create('ambassador_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ambassador_assets');
        Schema::dropIfExists('commission_entries');
        Schema::dropIfExists('ambassador_payouts');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('ambassadors');
    }
};
