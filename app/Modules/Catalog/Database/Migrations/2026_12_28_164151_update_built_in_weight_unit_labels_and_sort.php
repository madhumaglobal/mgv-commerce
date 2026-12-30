<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $units = [
            'g' => ['name' => 'Gram', 'sort_order' => 10],
            'kg' => ['name' => 'Kg', 'sort_order' => 20],
            'quintal' => ['name' => 'Quintal', 'sort_order' => 30],
            'ton' => ['name' => 'Tonne', 'sort_order' => 40],
        ];

        foreach ($units as $code => $values) {
            DB::table('weight_units')->where('code', $code)->update($values);
        }

        foreach (DB::table('weight_units')->where('is_system', false)->get(['id', 'name']) as $unit) {
            $name = trim((string) $unit->name);

            if ($name === '') {
                continue;
            }

            DB::table('weight_units')->where('id', $unit->id)->update([
                'name' => mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1),
            ]);
        }
    }

    public function down(): void
    {
        $units = [
            'g' => ['name' => 'Gram', 'sort_order' => 20],
            'kg' => ['name' => 'Kilogram', 'sort_order' => 10],
            'quintal' => ['name' => 'Quintal', 'sort_order' => 30],
            'ton' => ['name' => 'Tonne', 'sort_order' => 40],
        ];

        foreach ($units as $code => $values) {
            DB::table('weight_units')->where('code', $code)->update($values);
        }
    }
};
