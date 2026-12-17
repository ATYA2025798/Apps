<?php

namespace Database\Factories;

use App\Models\DistributionPoint;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DistributionPoint> */
class DistributionPointFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'نقطة '.fake()->unique()->numerify('###'),
            'area' => ArabicNames::region(),
            'lat' => fake()->randomFloat(7, 31.25, 31.55),
            'lng' => fake()->randomFloat(7, 34.25, 34.55),
            'is_active' => true,
        ];
    }
}
