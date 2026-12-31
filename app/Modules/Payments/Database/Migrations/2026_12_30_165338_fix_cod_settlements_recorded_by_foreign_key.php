<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cod_settlements') || ! Schema::hasColumn('cod_settlements', 'recorded_by')) {
            return;
        }

        if ($this->recordedByReferencesUsers()) {
            Schema::table('cod_settlements', function (Blueprint $table) {
                $table->dropForeign(['recorded_by']);
            });
        }

        if (! $this->recordedByIsInteger()) {
            Schema::table('cod_settlements', function (Blueprint $table) {
                $table->unsignedBigInteger('recorded_by')->nullable()->change();
            });
        }

        if (! $this->recordedByReferencesUsers()) {
            Schema::table('cod_settlements', function (Blueprint $table) {
                $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('cod_settlements') || ! Schema::hasColumn('cod_settlements', 'recorded_by')) {
            return;
        }

        if ($this->recordedByReferencesUsers()) {
            Schema::table('cod_settlements', function (Blueprint $table) {
                $table->dropForeign(['recorded_by']);
            });
        }

        if ($this->recordedByIsInteger()) {
            Schema::table('cod_settlements', function (Blueprint $table) {
                $table->char('recorded_by', 26)->nullable()->change();
            });
        }
    }

    private function recordedByIsInteger(): bool
    {
        return str_contains(strtolower(Schema::getColumnType('cod_settlements', 'recorded_by')), 'int');
    }

    private function recordedByReferencesUsers(): bool
    {
        return Schema::hasForeignKey('cod_settlements', ['recorded_by']);
    }
};
