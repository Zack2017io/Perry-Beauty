<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->unique()->comment('Set only for a real purchase, which earns the verified badge')->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('rating');
            $table->jsonb('aspects')->default('{}')->comment('Optional one-to-five ratings, such as softness');
            $table->text('body');
            $table->string('variant_title')->nullable()->comment('What was bought, such as length and shade');
            $table->string('status')->default('pending')->index();
            $table->string('reject_reason')->nullable();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'product_id']);
            $table->index(['product_id', 'status']);
        });
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range CHECK (rating BETWEEN 1 AND 5)');

        Schema::create('review_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->index()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('type');
            $table->timestamps();
        });

        Schema::create('review_votes', function (Blueprint $table) {
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->index()->constrained()->cascadeOnDelete();
            $table->primary(['review_id', 'customer_id']);
        });

        // Kept up to date by ReviewService, so product lists need no extra queries.
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('rating_average', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['rating_average', 'rating_count']));
        Schema::dropIfExists('review_votes');
        Schema::dropIfExists('review_media');
        Schema::dropIfExists('reviews');
    }
};
