<?php

namespace Database\Factories;

use App\Enums\PharmacyStatus;
use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pharmacy>
 */
class PharmacyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Pharmacy::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'name' => $this->faker->company.' فارما',
            'phone' => '+967'.$this->faker->unique()->numerify('77#######'),
            'password' => bcrypt('password'),
            'governorate' => $this->faker->randomElement(['صنعاء', 'عدن', 'تعز', 'الحديدة', 'إب', 'حضرموت']),
            'district' => 'التحرير',
            'address' => $this->faker->streetAddress,
            'latitude' => 15.369445,
            'longitude' => 44.191006,
            'license_number' => $this->faker->unique()->numerify('LIC######'),
            'license_issued_at' => now()->subYears(1),
            'license_expires_at' => now()->addYears(2),
            'license_file' => null,
            'insurance_networks' => null,
            'status' => PharmacyStatus::UnderReview,
            'otp_code_hash' => null,
            'otp_expires_at' => null,
            'phone_verified_at' => null,
            'working_hours' => null,
            'order_acceptance' => true,
        ];
    }
}
