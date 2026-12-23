<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id()->startingValue(1001);
            $table->string('token', 40)->unique()->comment('Lets the customer open the conversation from their email');
            $table->foreignId('assigned_to')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->index();
            $table->string('order_number', 50)->nullable()->comment('As the customer typed it');
            $table->unsignedSmallInteger('satisfaction')->nullable();
            $table->string('category');
            $table->string('status')->default('open')->index();
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->index()->constrained()->cascadeOnDelete();
            $table->boolean('is_from_store')->default(false);
            $table->foreignId('user_id')->nullable()->comment('Who answered for the store')->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('ticket_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->index()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('type');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_files');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};
