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
        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone_normalized', 20)->nullable()->after('phone');
        });

        DB::table('customers')
            ->orderBy('id')
            ->select(['id', 'phone'])
            ->each(function (object $customer): void {
                DB::table('customers')->where('id', $customer->id)->update([
                    'phone_normalized' => CustomerContactNormalizer::phoneKey($customer->phone),
                ]);
            });

        Schema::table('customers', function (Blueprint $table) {
            $table->unique('phone_normalized');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['phone_normalized']);
            $table->dropColumn('phone_normalized');
            $table->string('email')->nullable(false)->change();
        });
    }
};
