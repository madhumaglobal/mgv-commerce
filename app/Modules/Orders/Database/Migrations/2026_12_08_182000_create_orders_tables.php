<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->string('currency', 3)->default('USD');
            $table->decimal('subtotal', 20, 4)->default(0);
            $table->decimal('discount_total', 20, 4)->default(0);
            $table->decimal('tax_total', 20, 4)->default(0);
            $table->decimal('shipping_total', 20, 4)->default(0);
            $table->decimal('grand_total', 20, 4)->default(0);
            $table->boolean('prices_include_tax')->default(false);
            $table->json('tax_breakdown')->nullable();
            $table->string('shipping_method_id')->nullable();
            $table->string('shipping_method_code')->nullable();
            $table->string('shipping_method_name')->nullable();
            $table->json('shipping_snapshot')->nullable();
            $table->string('shipping_country_code', 2)->nullable();
            $table->string('shipping_state_code', 10)->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('product_id')->nullable();
            $table->string('product_variant_id')->nullable();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 20, 4);
            $table->decimal('line_total', 20, 4);
            $table->string('tax_class')->nullable();
            $table->decimal('tax_rate', 8, 4)->nullable();
            $table->decimal('tax_amount', 20, 4)->default(0);
            $table->json('tax_snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('shipping_method_id')->nullable();
            $table->string('method_name')->nullable();
            $table->decimal('amount', 20, 4)->default(0);
            $table->string('tracking_number')->nullable()->index();
            $table->string('status')->default('pending');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
