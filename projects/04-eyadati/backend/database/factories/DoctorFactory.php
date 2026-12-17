<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Doctor;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Doctor> */
class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => 'د. '.ArabicNames::person(),
            'specialty' => fake()->randomElement(['طب عام', 'أطفال', 'باطنية', 'جلدية']),
            'fee' => fake()->randomElement([3000, 5000, 7000]),
            'currency' => 'ILS',
            'room' => (string) fake()->numberBetween(1, 5),
            'is_active' => true,
        ];
    }
}
