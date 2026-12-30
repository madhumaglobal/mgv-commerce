<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mgv_extensions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('identifier')->unique();
            $table->string('package_name');
            $table->string('name');
            $table->string('version');
            $table->string('type', 32);
            $table->string('status', 32)->index();
            $table->string('provider');
            $table->string('path');
            $table->json('manifest')->nullable();
            $table->json('config')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mgv_extensions');
    }
};
