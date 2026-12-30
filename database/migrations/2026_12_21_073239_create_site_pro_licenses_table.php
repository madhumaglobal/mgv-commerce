<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_pro_licenses', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 64)->unique();
            $table->text('license_key')->nullable();
            $table->string('status', 24)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('checked_at')->nullable();
            $table->string('prefix', 24)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_pro_licenses');
    }
};
