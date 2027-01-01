<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo staff + clinic data are for local/testing only.
        if (! app()->isProduction()) {
            $this->call([DemoSeeder::class, InventorySeeder::class]);
        }
    }
}
