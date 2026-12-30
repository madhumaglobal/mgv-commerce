<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('placement_key', 64)->nullable()->unique()->after('number');
            $table->string('email')->nullable()->after('customer_id');
            $table->string('phone', 50)->nullable()->after('email');
            $table->string('customer_name')->nullable()->after('phone');
            $table->json('billing_address')->nullable()->after('customer_name');
            $table->json('shipping_address')->nullable()->after('billing_address');
            $table->boolean('shipping_same_as_billing')->default(true)->after('shipping_address');
            $table->string('coupon_code', 64)->nullable()->after('discount_total');
            $table->string('coupon_usage_id')->nullable()->after('coupon_code');
            $table->string('payment_method', 32)->nullable()->after('shipping_state_code');
            $table->string('payment_status', 32)->default('pending')->after('payment_method');
            $table->string('cart_id')->nullable()->after('payment_status');
            $table->text('notes')->nullable()->after('cart_id');
            $table->timestamp('placed_at')->nullable()->after('notes');
            $table->timestamp('cancelled_at')->nullable()->after('placed_at');

            $table->index(['email', 'created_at']);
            $table->index(['payment_status', 'status']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('variant_name')->nullable()->after('name');
            $table->json('product_snapshot')->nullable()->after('tax_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['variant_name', 'product_snapshot']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['email', 'created_at']);
            $table->dropIndex(['payment_status', 'status']);
            $table->dropColumn([
                'placement_key',
                'email',
                'phone',
                'customer_name',
                'billing_address',
                'shipping_address',
                'shipping_same_as_billing',
                'coupon_code',
                'coupon_usage_id',
                'payment_method',
                'payment_status',
                'cart_id',
                'notes',
                'placed_at',
                'cancelled_at',
            ]);
        });
    }
};
