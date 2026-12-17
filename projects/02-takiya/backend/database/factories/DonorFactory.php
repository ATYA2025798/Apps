<?php

namespace Database\Factories;

use App\Models\Donor;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Donor> */
class DonorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ArabicNames::person('male'),
            'country' => fake()->randomElement(['PS', 'JO', 'SA', 'QA', 'TR', 'DE', 'GB']),
            'phone' => '+9665'.fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
        ];
    }
}
