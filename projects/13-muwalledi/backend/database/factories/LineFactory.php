<?php

namespace Database\Factories;

use App\Models\Line;
use App\Models\PowerSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Line> */
class LineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'خط '.fake()->numberBetween(1, 50),
            'power_source_id' => PowerSource::factory(),
            'area' => 'حي تجريبي',
            'collector_id' => null,
            'route_order' => 0,
        ];
    }
}
