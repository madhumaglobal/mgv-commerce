<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extension-owned table. Prefixed with ext_ to keep extension data separate from core.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_hello_messages', function (Blueprint $table) {
            $table->id();
            $table->string('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_hello_messages');
    }
};
