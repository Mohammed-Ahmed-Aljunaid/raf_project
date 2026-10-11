<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PharmacyStatus;
use App\Models\Pharmacy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SamplePharmacySeeder extends Seeder
{
    public function run(): void
    {
        $pharmacies = [
            [
                'name' => 'صيدلية ابن سينا النموذجية',
                'phone' => '+967771234567',
                'password' => Hash::make('Secret123!'),
                'governorate' => 'صنعاء',
                'district' => 'التحرير',
                'address' => 'شارع علي عبدالمغني - جوار بنك اليمن الدولي',
                'latitude' => 15.3524,
                'longitude' => 44.2045,
                'license_number' => 'MOH-YE-2026-0891',
                'license_issued_at' => '2025-01-10',
                'license_expires_at' => '2027-01-10',
                'status' => PharmacyStatus::UnderReview,
                'order_acceptance' => true,
                'admin_notes' => 'صيدلية مركزية مكتملة الوثائق بانتظار الاعتماد الميداني.',
            ],
            [
                'name' => 'صيدلية الأمل الحديثة',
                'phone' => '+967772345678',
                'password' => Hash::make('Secret123!'),
                'governorate' => 'عدن',
                'district' => 'المعلا',
                'address' => 'الشارع الرئيسي - عمارة الشروق',
                'latitude' => 12.7871,
                'longitude' => 45.0123,
                'license_number' => 'MOH-YE-2026-0412',
                'license_issued_at' => '2024-05-15',
                'license_expires_at' => '2026-11-15',
                'status' => PharmacyStatus::UnderReview,
                'order_acceptance' => true,
                'admin_notes' => 'تم رفع صور الترخيص عبر التطبيق ومطلوب مطابقة السجل.',
            ],
            [
                'name' => 'صيدلية الشفاء الدولية',
                'phone' => '+967773456789',
                'password' => Hash::make('Secret123!'),
                'governorate' => 'تعز',
                'district' => 'المظفر',
                'address' => 'شارع جمال - أمام مستشفى الثورة',
                'latitude' => 13.5789,
                'longitude' => 44.0192,
                'license_number' => 'MOH-YE-2026-1105',
                'license_issued_at' => '2025-02-01',
                'license_expires_at' => '2027-02-01',
                'status' => PharmacyStatus::UnderReview,
                'order_acceptance' => true,
                'admin_notes' => 'طلب ترخيص جديد - يرجى مراجعة تخصص الصيدلي المسؤول.',
            ],
            [
                'name' => 'صيدلية الرازي المركزية',
                'phone' => '+967774567890',
                'password' => Hash::make('Secret123!'),
                'governorate' => 'حضرموت',
                'district' => 'المكلا',
                'address' => 'كورنيش المحضار - بجانب مجمع البندر',
                'latitude' => 14.5321,
                'longitude' => 49.1284,
                'license_number' => 'MOH-YE-2025-9921',
                'license_issued_at' => '2024-01-01',
                'license_expires_at' => '2027-01-01',
                'status' => PharmacyStatus::Approved,
                'order_acceptance' => true,
                'approved_at' => now()->subMonths(3),
                'admin_notes' => 'صيدلية نموذجية معتمدة.',
            ],
        ];

        foreach ($pharmacies as $item) {
            Pharmacy::query()->updateOrCreate(
                ['phone' => $item['phone']],
                $item
            );
        }
    }
}
