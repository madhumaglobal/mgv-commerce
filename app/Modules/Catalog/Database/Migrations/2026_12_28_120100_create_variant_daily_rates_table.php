<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('variant_daily_rates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->date('rate_date');
            $table->decimal('selling_price', 20, 4);
            $table->decimal('buying_price', 20, 4)->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();

            $table->unique(['product_variant_id', 'rate_date']);
            $table->index(['rate_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_daily_rates');
    }
};
