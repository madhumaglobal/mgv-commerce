<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_classes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tax_class_id')->constrained('tax_classes')->cascadeOnDelete();
            $table->string('name');
            $table->string('country_code', 2);
            $table->string('state_code', 10)->nullable();
            $table->decimal('rate', 8, 4);
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tax_class_id', 'country_code', 'state_code', 'is_active']);
            $table->index(['country_code', 'state_code']);
        });

        DB::table('tax_classes')->insert([
            'id' => (string) Str::ulid(),
            'code' => 'standard',
            'name' => 'Standard',
            'description' => 'Default product tax class. Rates are administrator-configured.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('tax_classes');
    }
};
