<?php

namespace App\Modules\Store\Database\Seeders;

use App\Modules\Store\Contracts\StoreSettingsContract;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        // Ensures the default active store exists (bootstrapped from config when missing).
        app(StoreSettingsContract::class)->currentStore();
    }
}
