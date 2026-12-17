<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Patient;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Patient> */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => ArabicNames::full(fake()->randomElement(['male', 'female'])),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'birth_year' => fake()->optional(0.6)->numberBetween(1950, 2022),
        ];
    }
}
