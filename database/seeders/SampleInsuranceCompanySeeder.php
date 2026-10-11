<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\InsuranceCompany;
use App\Models\InsuranceNetwork;
use Illuminate\Database\Seeder;

class SampleInsuranceCompanySeeder extends Seeder
{
    public function run(): void
    {
        // 1. شركة أمان للتأمين
        $aman = InsuranceCompany::query()->firstOrCreate(
            ['code' => 'AMAN'],
            [
                'name' => 'شركة أمان للتأمين الصحي',
                'phone' => '+9671200300',
                'email' => 'medical@aman-insurance.ye',
                'address' => 'صنعاء - شارع الزبيري - برج أمان',
                'is_active' => true,
                'notes' => 'اتفاقية معتمدة مع منصة رف لتسوية مطالبات الأدوية اللحظية.',
            ]
        );

        InsuranceNetwork::query()->firstOrCreate(
            ['insurance_company_id' => $aman->id, 'name' => 'الشبكة الذهبية (Gold Plan)'],
            [
                'coverage_percentage' => 80.00,
                'copay_percentage' => 20.00,
                'max_coverage_limit' => 100000.00,
                'requires_prescription' => true,
                'is_active' => true,
                'notes' => 'تغطي معظم الأدوية المزمنة والحادة مع إرفاق وصفة طبية.',
            ]
        );

        InsuranceNetwork::query()->firstOrCreate(
            ['insurance_company_id' => $aman->id, 'name' => 'شبكة كبار الشخصيات (VIP Care)'],
            [
                'coverage_percentage' => 90.00,
                'copay_percentage' => 10.00,
                'max_coverage_limit' => 250000.00,
                'requires_prescription' => true,
                'is_active' => true,
                'notes' => 'تغطية واسعة تشمل الفيتامينات العلاجية ومسكنات OTC المصرحة.',
            ]
        );

        InsuranceNetwork::query()->firstOrCreate(
            ['insurance_company_id' => $aman->id, 'name' => 'الشبكة الفضية (Silver Plan)'],
            [
                'coverage_percentage' => 70.00,
                'copay_percentage' => 30.00,
                'max_coverage_limit' => 50000.00,
                'requires_prescription' => true,
                'is_active' => true,
            ]
        );

        // 2. الشركة المتحدة للتأمين
        $uic = InsuranceCompany::query()->firstOrCreate(
            ['code' => 'UIC'],
            [
                'name' => 'الشركة المتحدة للتأمين (UIC)',
                'phone' => '+9671450600',
                'email' => 'claims@uic.com.ye',
                'address' => 'صنعاء - شارع حده',
                'is_active' => true,
                'notes' => 'ربط إلكتروني فوري للموافقات الطبية.',
            ]
        );

        InsuranceNetwork::query()->firstOrCreate(
            ['insurance_company_id' => $uic->id, 'name' => 'الخطة الشاملة (Comprehensive)'],
            [
                'coverage_percentage' => 85.00,
                'copay_percentage' => 15.00,
                'max_coverage_limit' => 120000.00,
                'requires_prescription' => true,
                'is_active' => true,
            ]
        );

        // 3. شركة سبأ للتأمين
        $saba = InsuranceCompany::query()->firstOrCreate(
            ['code' => 'SABA'],
            [
                'name' => 'شركة سبأ للتأمين الصحي',
                'phone' => '+9671330440',
                'email' => 'info@saba-insurance.ye',
                'address' => 'عدن - المعلا',
                'is_active' => true,
            ]
        );

        InsuranceNetwork::query()->firstOrCreate(
            ['insurance_company_id' => $saba->id, 'name' => 'الشبكة الخضراء (Green Network)'],
            [
                'coverage_percentage' => 80.00,
                'copay_percentage' => 20.00,
                'max_coverage_limit' => 80000.00,
                'requires_prescription' => true,
                'is_active' => true,
            ]
        );
    }
}
