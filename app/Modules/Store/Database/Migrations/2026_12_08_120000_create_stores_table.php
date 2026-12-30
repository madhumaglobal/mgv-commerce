<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true)->index();

            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();

            $table->string('contact_email');
            $table->string('contact_phone')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country', 2)->default('US');

            $table->string('currency', 3)->default('USD');
            $table->string('currency_symbol', 8)->default('$');
            $table->string('timezone')->default('UTC');
            $table->string('date_format')->default('Y-m-d');
            $table->string('locale', 12)->default('en');

            $table->json('tax_settings')->nullable();
            $table->json('order_settings')->nullable();
            $table->json('inventory_settings')->nullable();
            $table->json('customer_settings')->nullable();
            $table->json('seo_settings')->nullable();
            $table->json('social_links')->nullable();
            $table->text('email_settings')->nullable(); // encrypted JSON blob
            $table->json('maintenance_settings')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
