<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DosageForm;
use App\Models\Medicine;
use Illuminate\Database\Seeder;

class SampleMedicineCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'name' => 'Augmentin 1g',
                'active_ingredient' => 'Amoxicillin / Clavulanic acid',
                'concentration' => '1000mg',
                'dosage_form' => DosageForm::TABLET,
                'requires_prescription' => true,
                'max_price' => 4500.00,
                'manufacturer' => 'GlaxoSmithKline (GSK)',
                'package_size' => 'علبة 14 قرص',
                'description' => 'مضاد حيوي واسع المجال لعلاج التهابات الجهاز التنفسي والمسالك البولية. يتطلب وصفة طبية إلزامية.',
                'is_active' => true,
            ],
            [
                'name' => 'Panadol Extra',
                'active_ingredient' => 'Paracetamol / Caffeine',
                'concentration' => '500mg / 65mg',
                'dosage_form' => DosageForm::TABLET,
                'requires_prescription' => false,
                'max_price' => 1500.00,
                'manufacturer' => 'GSK Consumer Healthcare',
                'package_size' => 'شريط 24 قرص',
                'description' => 'مسكن للآلام وخافض للحرارة مع الكافيين لتعزيز الفاعلية، متاح بدون وصفة طبية (OTC).',
                'is_active' => true,
            ],
            [
                'name' => 'Amoxil 500mg',
                'active_ingredient' => 'Amoxicillin',
                'concentration' => '500mg',
                'dosage_form' => DosageForm::CAPSULE,
                'requires_prescription' => true,
                'max_price' => 2800.00,
                'manufacturer' => 'الشركة الدوائية الحديثة',
                'package_size' => 'علبة 20 كبسولة',
                'description' => 'مضاد حيوي بكتيري لعلاج عدوى الحلق والأذن واللوزتين.',
                'is_active' => true,
            ],
            [
                'name' => 'Ventolin Inhaler',
                'active_ingredient' => 'Salbutamol',
                'concentration' => '100 mcg / dose',
                'dosage_form' => DosageForm::INHALER,
                'requires_prescription' => true,
                'max_price' => 3800.00,
                'manufacturer' => 'GSK',
                'package_size' => 'بخاخ 200 جرعة',
                'description' => 'موسع للشعب الهوائية سريع المفعول لعلاج نوبات الربو وضيق التنفس.',
                'is_active' => true,
            ],
            [
                'name' => 'Cataflam 50mg',
                'active_ingredient' => 'Diclofenac Potassium',
                'concentration' => '50mg',
                'dosage_form' => DosageForm::TABLET,
                'requires_prescription' => false,
                'max_price' => 1900.00,
                'manufacturer' => 'Novartis',
                'package_size' => 'شريط 20 قرص',
                'description' => 'مضاد للالتهاب ومسكن لآلام الأسنان والمفاصل والعضلات.',
                'is_active' => true,
            ],
            [
                'name' => 'Omeprazole 20mg',
                'active_ingredient' => 'Omeprazole',
                'concentration' => '20mg',
                'dosage_form' => DosageForm::CAPSULE,
                'requires_prescription' => false,
                'max_price' => 2200.00,
                'manufacturer' => 'سبأ فارما',
                'package_size' => 'علبة 14 كبسولة',
                'description' => 'مثبط لمضخة البروتون لعلاج حموضة المعدة وارتجاع المريء وقرحة الاثني عشر.',
                'is_active' => true,
            ],
        ];

        foreach ($catalog as $item) {
            Medicine::query()->updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
