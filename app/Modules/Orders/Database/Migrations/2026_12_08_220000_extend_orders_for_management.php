<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->unique()->after('number');
            $table->timestamp('invoiced_at')->nullable()->after('invoice_number');
            $table->timestamp('completed_at')->nullable()->after('cancelled_at');
            $table->timestamp('refunded_at')->nullable()->after('completed_at');
            $table->json('coupon_snapshot')->nullable()->after('coupon_usage_id');
            $table->json('customer_snapshot')->nullable()->after('customer_name');
            $table->text('admin_notes')->nullable()->after('notes');
        });

        // Remap legacy checkout statuses to the Order Management vocabulary.
        $map = [
            'pending_payment' => 'pending',
            'payment_failed' => 'pending',
            'placed' => 'processing',
            'confirmed' => 'processing',
            'pending' => 'pending',
            'cancelled' => 'cancelled',
        ];

        foreach ($map as $from => $to) {
            DB::table('orders')->where('status', $from)->update(['status' => $to]);
        }

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('actor_type', 32)->nullable(); // admin|customer|system
            $table->ulid('actor_id')->nullable();
            $table->string('note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
            $table->index(['to_status', 'created_at']);
        });

        Schema::create('order_notes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('visibility', 16)->default('admin'); // admin|customer
            $table->text('body');
            $table->string('author_type', 32)->nullable();
            $table->ulid('author_id')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'visibility', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notes');
        Schema::dropIfExists('order_status_histories');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_number',
                'invoiced_at',
                'completed_at',
                'refunded_at',
                'coupon_snapshot',
                'customer_snapshot',
                'admin_notes',
            ]);
        });
    }
};
