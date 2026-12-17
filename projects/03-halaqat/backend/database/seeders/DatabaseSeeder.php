<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('halaqat:import-quran');
        $this->call([
            RolesSeeder::class,
            HalaqatDemoSeeder::class,
        ]);
    }
}
