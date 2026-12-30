<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_locations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['is_default', 'is_active']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_location_id')->constrained('inventory_locations')->cascadeOnDelete();
            $table->foreignUlid('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->ulid('product_id')->nullable()->index();
            $table->string('sku')->nullable()->index();
            $table->string('stock_reference')->nullable()->index();
            $table->integer('on_hand')->default(0);
            $table->integer('reserved')->default(0);
            $table->timestamps();

            $table->unique(['inventory_location_id', 'product_variant_id'], 'inventory_items_location_variant_unique');
            $table->index(['product_variant_id', 'on_hand']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignUlid('inventory_location_id')->constrained('inventory_locations')->cascadeOnDelete();
            $table->ulid('product_variant_id')->index();
            $table->string('type', 40);
            $table->integer('quantity'); // absolute units moved
            $table->integer('on_hand_delta')->default(0);
            $table->integer('reserved_delta')->default(0);
            $table->integer('on_hand_before');
            $table->integer('on_hand_after');
            $table->integer('reserved_before');
            $table->integer('reserved_after');
            $table->string('reason')->nullable();
            $table->string('reference_type', 64)->nullable();
            $table->ulid('reference_id')->nullable();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->string('actor_type', 32)->nullable();
            $table->ulid('actor_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->ulid('product_variant_id')->index();
            $table->unsignedInteger('quantity');
            $table->string('status', 24)->default('active'); // active|committed|released
            $table->string('reference_type', 64);
            $table->ulid('reference_id');
            $table->string('idempotency_key', 128)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_locations');
    }
};
