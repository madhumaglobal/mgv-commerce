<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('gateway', 64)->unique();
            $table->boolean('is_enabled')->default(false);
            $table->string('mode', 16)->default('test');
            $table->text('credentials')->nullable(); // encrypted JSON
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway', 64)->nullable()->after('provider');
            $table->string('transaction_reference')->nullable()->after('intent_id');
            $table->string('refund_reference')->nullable()->after('transaction_reference');
            $table->string('idempotency_key', 128)->nullable()->unique()->after('refund_reference');
            $table->string('mode', 16)->nullable()->after('idempotency_key');
            $table->decimal('refunded_amount', 20, 4)->default(0)->after('amount');

            $table->index(['gateway', 'status']);
            $table->index(['transaction_reference']);
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('message')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        Schema::create('payment_webhook_deliveries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('gateway', 64);
            $table->string('delivery_id');
            $table->string('event_type', 64)->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->string('status', 32)->default('processed');
            $table->foreignUlid('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'delivery_id']);
            $table->index(['gateway', 'processed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_deliveries');
        Schema::dropIfExists('payment_events');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['gateway', 'status']);
            $table->dropIndex(['transaction_reference']);
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'gateway',
                'transaction_reference',
                'idempotency_key',
                'mode',
                'refunded_amount',
                'refund_reference',
            ]);
        });

        Schema::dropIfExists('payment_gateway_settings');
    }
};
