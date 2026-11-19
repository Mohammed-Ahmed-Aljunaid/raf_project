<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. بذور خط الأساس الإلزامية وبيانات المنظومة الواقعية (Production Baseline)
        $this->call([
            RoleSeeder::class,
            AdminUserSeeder::class,
            RealYemeniMedicineCatalogSeeder::class,
            StaffUserSeeder::class,
        ]);
    }
}