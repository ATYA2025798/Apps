<?php

namespace Database\Factories;

use App\Enums\SourceType;
use App\Models\PowerSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PowerSource> */
class PowerSourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'مولّد '.fake()->numberBetween(1, 99).' (تجريبي)',
            'type' => SourceType::Diesel,
            'capacity_kva' => fake()->randomElement([60, 100, 150, 250]),
            'location' => 'غزة',
            'is_active' => true,
        ];
    }
}
