<?php

namespace Database\Factories;

use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Zone> */
class ZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'منطقة '.fake()->unique()->numberBetween(1, 9999),
            'delivery_fee' => 1000,
            'center_lat' => 31.50 + fake()->randomFloat(4, -0.05, 0.05),
            'center_lng' => 34.46 + fake()->randomFloat(4, -0.05, 0.05),
            'is_active' => true,
        ];
    }
}
