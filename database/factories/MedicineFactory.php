<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DosageForm;
use App\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word() . ' ' . fake()->randomElement(['500mg', '1g', '20mg', '100mg']),
            'active_ingredient' => fake()->words(2, true),
            'concentration' => fake()->randomElement(['250mg', '500mg', '1000mg', '20mg/5ml']),
            'dosage_form' => fake()->randomElement(DosageForm::cases()),
            'requires_prescription' => fake()->boolean(40),
            'max_price' => fake()->randomFloat(2, 500, 15000),
            'manufacturer' => fake()->randomElement([
                'الشركة الدوائية الحديثة',
                'سبأ فارما',
                'شفا فارما',
                'GSK',
                'Novartis',
                'Pfizer',
                'Sanofi',
            ]),
            'package_size' => fake()->randomElement(['علبة 20 قرص', 'علبة 14 كبسولة', 'زجاجة 100 مل']),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function otc(): static
    {
        return $this->state(fn () => [
            'requires_prescription' => false,
        ]);
    }

    public function prescriptionRequired(): static
    {
        return $this->state(fn () => [
            'requires_prescription' => true,
        ]);
    }
}
