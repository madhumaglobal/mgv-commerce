<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copy the daily rate in force onto each weight product, then retire daily rates.
 */
return new class extends Migration
{
    public function up(): void
    {
        $timezone = DB::table('stores')->value('timezone') ?: 'UTC';
        $today = now($timezone)->toDateString();

        $rates = DB::table('variant_daily_rates')
            ->join('product_variants', 'product_variants.id', '=', 'variant_daily_rates.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.sold_by', 'weight')
            ->whereDate('variant_daily_rates.rate_date', '<=', $today)
            ->orderByDesc('variant_daily_rates.rate_date')
            ->get(['variant_daily_rates.product_variant_id', 'variant_daily_rates.selling_price', 'variant_daily_rates.buying_price'])
            ->unique('product_variant_id');

        foreach ($rates as $rate) {
            $prices = ['regular_price' => $rate->selling_price, 'updated_at' => now()];

            if ($rate->buying_price !== null) {
                $prices['cost_price'] = $rate->buying_price;
            }

            DB::table('product_variants')->where('id', $rate->product_variant_id)->update($prices);
        }

        Schema::dropIfExists('variant_daily_rates');
    }

    /**
     * Recreates the empty table; the moved prices stay on the products.
     */
    public function down(): void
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
};
