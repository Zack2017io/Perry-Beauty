<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('heading');
            $table->text('body')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('button_label')->nullable();
            $table->string('button_url')->nullable();
            $table->foreignId('collection_id')->nullable()->comment('Which products to show')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position');
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('body');
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_links', function (Blueprint $table) {
            $table->id();
            $table->string('place');
            $table->string('label');
            $table->string('url');
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_links');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('home_sections');
    }
};
