<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type');
            $table->decimal('value', 20, 4)->default(0);
            $table->decimal('min_subtotal', 20, 4)->nullable();
            $table->decimal('max_discount', 20, 4)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_per_customer')->nullable();
            $table->unsignedInteger('times_used')->default(0);
            $table->boolean('allows_stacking')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        Schema::create('coupon_product', function (Blueprint $table) {
            $table->ulid('coupon_id');
            $table->ulid('product_id');
            $table->primary(['coupon_id', 'product_id']);
            $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::create('coupon_category', function (Blueprint $table) {
            $table->ulid('coupon_id');
            $table->ulid('category_id');
            $table->primary(['coupon_id', 'category_id']);
            $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
        });

        Schema::create('coupon_customer', function (Blueprint $table) {
            $table->ulid('coupon_id');
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->primary(['coupon_id', 'customer_id']);
            $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('order_id')->nullable()->index();
            $table->string('cart_id')->nullable()->index();
            $table->decimal('discount_amount', 20, 4)->default(0);
            $table->boolean('free_shipping')->default(false);
            $table->string('status', 32)->default('redeemed');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['coupon_id', 'status']);
            $table->index(['coupon_id', 'customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupon_customer');
        Schema::dropIfExists('coupon_category');
        Schema::dropIfExists('coupon_product');
        Schema::dropIfExists('coupons');
    }
};
