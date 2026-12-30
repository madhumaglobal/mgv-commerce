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
        Schema::create('weight_units', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('symbol', 32);
            $table->decimal('kg_factor', 16, 6);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('weight_unit', 32)->nullable()->after('sold_by');
        });

        $now = now();
        $units = [
            ['kg', 'Kilogram', 'kg', '1.000000', 10],
            ['g', 'Gram', 'g', '0.001000', 20],
            ['quintal', 'Quintal', 'quintal', '100.000000', 30],
            ['ton', 'Tonne', 'ton', '1000.000000', 40],
        ];

        foreach ($units as [$code, $name, $symbol, $factor, $sort]) {
            DB::table('weight_units')->insert([
                'id' => (string) Str::ulid(),
                'code' => $code,
                'name' => $name,
                'symbol' => $symbol,
                'kg_factor' => $factor,
                'is_system' => true,
                'is_active' => true,
                'sort_order' => $sort,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('products')->where('sold_by', 'weight')->whereNull('weight_unit')->update([
            'weight_unit' => 'kg',
        ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('weight_unit');
        });

        Schema::dropIfExists('weight_units');
    }
};
