<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('provider_key', 64)->nullable()->after('method_name');
            $table->string('provider_name')->nullable()->after('provider_key');
            $table->string('tracking_url')->nullable()->after('tracking_number');
            $table->timestamp('shipment_date')->nullable()->after('tracking_url');
            $table->text('notes')->nullable()->after('delivered_at');
            $table->boolean('notify_customer')->default(false)->after('notes');
            $table->unsignedSmallInteger('sequence')->default(1)->after('order_id');

            $table->index(['provider_key', 'status']);
        });

        Schema::create('shipment_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignUlid('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['shipment_id', 'order_item_id']);
            $table->index(['order_item_id']);
        });

        Schema::create('shipment_status_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('actor_type', 32)->nullable();
            $table->ulid('actor_id')->nullable();
            $table->string('note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_status_histories');
        Schema::dropIfExists('shipment_items');

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex(['provider_key', 'status']);
            $table->dropColumn([
                'provider_key',
                'provider_name',
                'tracking_url',
                'shipment_date',
                'notes',
                'notify_customer',
                'sequence',
            ]);
        });
    }
};
