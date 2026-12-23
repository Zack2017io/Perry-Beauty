<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_location_id')->index()->constrained()->restrictOnDelete();
            $table->integer('on_hand')->default(0);
            $table->timestamps();
            $table->unique(['product_variant_id', 'stock_location_id']);
        });
        DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_levels_on_hand_not_negative CHECK (on_hand >= 0)');

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('stock_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reason');
            $table->integer('change');
            $table->integer('on_hand_after');
            $table->string('note')->nullable();
            $table->timestamp('created_at');
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION reject_stock_movement_change() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'stock_movements is append-only';
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER stock_movements_append_only BEFORE UPDATE OR DELETE ON stock_movements
                FOR EACH ROW EXECUTE FUNCTION reject_stock_movement_change();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('stock_locations');
        DB::unprepared('DROP FUNCTION IF EXISTS reject_stock_movement_change()');
    }
};
