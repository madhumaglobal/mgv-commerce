<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes supporting catalog search, checkout lookups, and dashboard/report date filters.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['placed_at', 'status'], 'orders_placed_at_status_index');
            $table->index(['created_at', 'status'], 'orders_created_at_status_index');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->index('product_variant_id', 'order_items_product_variant_id_index');
            $table->index('product_id', 'order_items_product_id_index');
            $table->index(['order_id', 'product_variant_id'], 'order_items_order_variant_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'published_at'], 'products_status_published_at_index');
            $table->index(['status', 'deleted_at', 'published_at'], 'products_status_deleted_published_index');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'paid_at'], 'payments_status_paid_at_index');
            $table->index(['created_at', 'status'], 'payments_created_at_status_index');
        });

        Schema::table('inventory_reservations', function (Blueprint $table) {
            $table->index(['product_variant_id', 'status'], 'inventory_reservations_variant_status_index');
            $table->index(['status', 'expires_at'], 'inventory_reservations_status_expires_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_placed_at_status_index');
            $table->dropIndex('orders_created_at_status_index');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('order_items_product_variant_id_index');
            $table->dropIndex('order_items_product_id_index');
            $table->dropIndex('order_items_order_variant_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_published_at_index');
            $table->dropIndex('products_status_deleted_published_index');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_status_paid_at_index');
            $table->dropIndex('payments_created_at_status_index');
        });

        Schema::table('inventory_reservations', function (Blueprint $table) {
            $table->dropIndex('inventory_reservations_variant_status_index');
            $table->dropIndex('inventory_reservations_status_expires_index');
        });
    }
};
