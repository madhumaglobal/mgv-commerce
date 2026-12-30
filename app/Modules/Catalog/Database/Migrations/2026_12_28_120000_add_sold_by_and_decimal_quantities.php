<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sold_by', 16)->default('piece')->after('type');
        });

        $this->decimals([
            'cart_items' => ['quantity'],
            'order_items' => ['quantity'],
            'purchase_items' => ['quantity'],
            'shipment_items' => ['quantity'],
            'inventory_items' => ['on_hand', 'reserved'],
            'inventory_reservations' => ['quantity'],
            'inventory_movements' => [
                'quantity',
                'on_hand_delta',
                'reserved_delta',
                'on_hand_before',
                'on_hand_after',
                'reserved_before',
                'reserved_after',
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sold_by');
        });
    }

    /**
     * @param  array<string, list<string>>  $tables
     */
    private function decimals(array $tables): void
    {
        foreach ($tables as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        $blueprint->decimal($column, 12, 3)->default(0)->change();
                    }
                }
            });
        }
    }
};
