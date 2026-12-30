<?php

use App\Modules\Customers\Support\CustomerContactNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('phone_normalized', 20)->nullable()->after('phone');
        });

        $seen = [];

        DB::table('suppliers')
            ->orderBy('id')
            ->select(['id', 'phone'])
            ->each(function (object $supplier) use (&$seen): void {
                $key = CustomerContactNormalizer::phoneKey($supplier->phone);

                if ($key === null || isset($seen[$key])) {
                    return;
                }

                $seen[$key] = true;
                DB::table('suppliers')->where('id', $supplier->id)->update(['phone_normalized' => $key]);
            });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->unique('phone_normalized');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique(['phone_normalized']);
            $table->dropColumn('phone_normalized');
        });
    }
};
