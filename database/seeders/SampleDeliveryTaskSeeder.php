<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DeliveryTaskStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\DeliveryEmployee;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskMedicine;
use App\Models\DeliveryTaskPickup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SampleDeliveryTaskSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إنشاء حسابات مستخدمي السائقين وموديلات DeliveryEmployee
        $driverUser1 = User::query()->updateOrCreate(
            ['phone' => '+967770002233'],
            [
                'name' => 'الكابتن يحيى الوادعي',
                'email' => 'driver.yahya@raf.local',
                'governorate' => 'صنعاء',
                'district' => 'السبعين',
                'password' => Hash::make('Secret123!'),
                'phone_verified_at' => now(),
                'status' => UserStatus::Active,
            ]
        );
        $driverUser1->syncRoles([UserRole::Driver->value]);

        $employee1 = DeliveryEmployee::query()->updateOrCreate(
            ['user_id' => $driverUser1->id],
            [
                'name' => 'الكابتن يحيى الوادعي',
                'phone' => '+967770002233',
                'employee_number' => 'DRV-101',
                'license_number' => 'LIC-DRV-001',
                'vehicle_type' => 'دراجة نارية',
                'vehicle_plate' => 'صنعاء 12-4455',
                'is_available' => true,
                'is_active' => true,
            ]
        );

        $driverUser2 = User::query()->updateOrCreate(
            ['phone' => '+967770003344'],
            [
                'name' => 'الكابتن عمار الصبري',
                'email' => 'driver.ammar@raf.local',
                'governorate' => 'صنعاء',
                'district' => 'التحرير',
                'password' => Hash::make('Secret123!'),
                'phone_verified_at' => now(),
                'status' => UserStatus::Active,
            ]
        );
        $driverUser2->syncRoles([UserRole::Driver->value]);

        $employee2 = DeliveryEmployee::query()->updateOrCreate(
            ['user_id' => $driverUser2->id],
            [
                'name' => 'الكابتن عمار الصبري',
                'phone' => '+967770003344',
                'employee_number' => 'DRV-102',
                'license_number' => 'LIC-DRV-002',
                'vehicle_type' => 'دراجة نارية',
                'vehicle_plate' => 'صنعاء 12-7788',
                'is_available' => true,
                'is_active' => true,
            ]
        );

        // جلب طلبات وصيدليات
        $orders = Order::query()->get();
        $order1 = $orders->first();
        $order2 = $orders->skip(1)->first() ?? $order1;
        $order3 = $orders->skip(2)->first() ?? $order1;

        $pharmacy1 = Pharmacy::query()->first();
        $pharmacy2 = Pharmacy::query()->skip(1)->first() ?? $pharmacy1;

        if (! $order1) {
            return;
        }

        // 2. مهمة بحالة ProblemReported (تم الإبلاغ عن مشكلة أثناء الفحص بالصيدلية - البند 53)
        $taskProblem = DeliveryTask::query()->updateOrCreate(
            ['order_id' => $order1->id],
            [
                'delivery_employee_id' => $employee1->id,
                'status' => DeliveryTaskStatus::ProblemReported,
                'pickup_started_at' => now()->subMinutes(40),
                'otp' => '482910',
            ]
        );

        $pickup1 = DeliveryTaskPickup::query()->updateOrCreate(
            [
                'delivery_task_id' => $taskProblem->id,
                'pharmacy_id' => $pharmacy1?->id,
            ],
            [
                'stop_sequence' => 1,
                'status' => 'problem_reported',
                'handover_verification_code' => 'PIN-7890',
                'arrived_at' => now()->subMinutes(35),
                'problem_notes' => 'الدواء المقدم من الصيدلي عبوته تالفة وتاريخ الانتهاء قريب جداً (أقل من 3 أشهر).',
            ]
        );

        $orderItem1 = OrderItem::query()->where('order_id', $order1->id)->first();
        if ($orderItem1) {
            DeliveryTaskMedicine::query()->updateOrCreate(
                [
                    'delivery_task_id' => $taskProblem->id,
                    'order_item_id' => $orderItem1->id,
                ],
                [
                    'quantity_expected' => $orderItem1->quantity,
                    'quantity_actual' => 0,
                    'is_verified' => false,
                    'problem_reason' => 'عبوة تالفة وتاريخ انتهاء غير مطابق للسياسة',
                    'driver_notes' => 'رفضت استلام العبوة بناءً على فحص السياسة الآلي، وتتطلب توجيه الموزع.',
                ]
            );
        }

        // 3. مهمة متعددة الصيدليات (Multi-Stop Pickup - محطتي استلام)
        if ($order2) {
            $taskMulti = DeliveryTask::query()->updateOrCreate(
                ['order_id' => $order2->id],
                [
                    'delivery_employee_id' => $employee2->id,
                    'status' => DeliveryTaskStatus::Assigned,
                    'pickup_started_at' => now()->subMinutes(15),
                    'otp' => '918234',
                ]
            );

            DeliveryTaskPickup::query()->updateOrCreate(
                [
                    'delivery_task_id' => $taskMulti->id,
                    'stop_sequence' => 1,
                ],
                [
                    'pharmacy_id' => $pharmacy1?->id,
                    'status' => 'pending',
                    'handover_verification_code' => 'PIN-1122',
                ]
            );

            DeliveryTaskPickup::query()->updateOrCreate(
                [
                    'delivery_task_id' => $taskMulti->id,
                    'stop_sequence' => 2,
                ],
                [
                    'pharmacy_id' => $pharmacy2?->id,
                    'status' => 'pending',
                    'handover_verification_code' => 'PIN-3344',
                ]
            );
        }

        // 4. مهمة في الطريق للتسليم للعميل (OutForDelivery)
        if ($order3) {
            $taskOut = DeliveryTask::query()->updateOrCreate(
                ['order_id' => $order3->id],
                [
                    'delivery_employee_id' => $employee1->id,
                    'status' => DeliveryTaskStatus::OutForDelivery,
                    'pickup_started_at' => now()->subHours(1),
                    'pickup_completed_at' => now()->subMinutes(30),
                    'out_for_delivery_at' => now()->subMinutes(25),
                    'otp' => '551290',
                ]
            );
        }
    }
}
