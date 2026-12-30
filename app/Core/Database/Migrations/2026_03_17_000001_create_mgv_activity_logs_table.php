<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mgv_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action')->index();
            $table->text('description')->nullable();
            $table->json('context')->nullable();
            $table->nullableMorphs('causer');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mgv_activity_logs');
    }
};
