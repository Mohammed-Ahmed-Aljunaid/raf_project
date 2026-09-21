<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // 🟨 افتراض معتمد للـMVP: بيانات Admin افتراضية (غيّرها لاحقاً)
        $adminPhone = '+967700000000';
        $adminEmail = 'admin@raf.local';
        $adminPassword = 'ChangeMe123!';

        $admin = User::query()->updateOrCreate(
            ['phone' => $adminPhone],
            [
                'name'        => 'Super Admin',
                'email'       => $adminEmail,
                'governorate' => 'صنعاء',
                'district'    => 'التحرير',
                'password'    => Hash::make($adminPassword),
            ]
        );

        $admin->syncRoles([UserRole::Admin->value]);
    }
}
