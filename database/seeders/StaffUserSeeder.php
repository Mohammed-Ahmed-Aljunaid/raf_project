<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffUserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = 'ChangeMe123!';

        $staffUsers = [
            [
                'name' => 'مراجع التراخيص (أحمد العولقي)',
                'email' => 'approver@raf.local',
                'phone' => '+967711111111',
                'role' => UserRole::PharmacyApprover->value,
            ],
            [
                'name' => 'مشرف العمليات (محمد العدني)',
                'email' => 'operations@raf.local',
                'phone' => '+967722222222',
                'role' => UserRole::Operations->value,
            ],
            [
                'name' => 'مسؤول السائقين (خالد التعزي)',
                'email' => 'dispatcher@raf.local',
                'phone' => '+967733333333',
                'role' => UserRole::Dispatcher->value,
            ],
            [
                'name' => 'أخصائي الدعم والنزاعات (سارة الصنعاني)',
                'email' => 'support@raf.local',
                'phone' => '+967744444444',
                'role' => UserRole::Support->value,
            ],
        ];

        foreach ($staffUsers as $staff) {
            $user = User::query()->updateOrCreate(
                ['email' => $staff['email']],
                [
                    'name' => $staff['name'],
                    'phone' => $staff['phone'],
                    'governorate' => 'صنعاء',
                    'district' => 'السبعين',
                    'password' => Hash::make($defaultPassword),
                    'phone_verified_at' => now(),
                    'status' => UserStatus::Active,
                ]
            );

            $user->syncRoles([$staff['role']]);
        }
    }
}
