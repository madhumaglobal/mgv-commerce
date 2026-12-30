<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_zone_locations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('shipping_zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->string('country_code', 2);
            $table->string('state_code', 10)->nullable();
            $table->timestamps();

            $table->unique(['shipping_zone_id', 'country_code', 'state_code'], 'shipping_zone_location_unique');
            $table->index(['country_code', 'state_code']);
        });

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('shipping_zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->string('type');
            $table->decimal('flat_amount', 20, 4)->nullable();
            $table->decimal('free_over_amount', 20, 4)->nullable();
            $table->decimal('min_order_amount', 20, 4)->nullable();
            $table->decimal('weight_rate_per_unit', 20, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['shipping_zone_id', 'code']);
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('shipping_method_weight_rates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('shipping_method_id')->constrained('shipping_methods')->cascadeOnDelete();
            $table->decimal('min_weight', 12, 4)->default(0);
            $table->decimal('max_weight', 12, 4)->nullable();
            $table->decimal('amount', 20, 4);
            $table->timestamps();

            $table->index(['shipping_method_id', 'min_weight']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_method_weight_rates');
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('shipping_zone_locations');
        Schema::dropIfExists('shipping_zones');
    }
};
