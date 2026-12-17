<?php

namespace Database\Factories;

use App\Models\Hospital;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hospital>
 */
class HospitalFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'مستشفى '.fake()->unique()->randomElement(['الأمل', 'النور', 'الرحمة', 'السلام', 'الشفاء', 'الوفاء', 'الحياة', 'الهدى']).' (تجريبي)',
            'city' => 'غزة',
            'address' => 'شارع تجريبي '.fake()->numberBetween(1, 50),
            'blood_bank_phone' => '082'.fake()->numerify('######'),
            'lat' => 31.52,
            'lng' => 34.45,
        ];
    }

    public function verified(): static
    {
        return $this->afterCreating(fn (Hospital $h) => $h->forceFill(['verified_at' => now()])->save());
    }
}
