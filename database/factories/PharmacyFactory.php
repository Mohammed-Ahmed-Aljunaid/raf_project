<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Pharmacy>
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
            'name' => $this->faker->company,
            'phone' => $this->faker->unique()->phoneNumber,
            'password' => bcrypt('password'), // or use Hash::make('password')
            'governorate' => $this->faker->state,
            'district' => $this->faker->city,
            'address' => $this->faker->address,
            'latitude' => $this->faker->latitude,
            'longitude' => $this->faker->longitude,
            'license_number' => $this->faker->unique()->numerify('LIC######'),
            'license_issued_at' => $this->faker->date,
            'license_expires_at' => $this->faker->date,
            'license_file' => null,
            'insurance_networks' => null,
            'status' => \App\Enums\PharmacyStatus::UnderReview,
            'otp_code_hash' => null,
            'otp_expires_at' => null,
            'phone_verified_at' => null,
            'working_hours' => null,
            'order_acceptance' => true,
        ];
    }
}