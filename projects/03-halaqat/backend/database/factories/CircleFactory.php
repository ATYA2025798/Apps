<?php

namespace Database\Factories;

use App\Models\Center;
use App\Models\Circle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Circle> */
class CircleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'center_id' => Center::factory(),
            'teacher_id' => null,
            'name' => 'حلقة '.fake()->randomElement(['أبي بكر', 'عمر', 'عثمان', 'علي', 'مصعب', 'خديجة', 'عائشة', 'أسماء']).' '.fake()->unique()->numberBetween(1, 9999),
            'starts_at' => '15:30',
            'ends_at' => '17:30',
            'days' => ['sat', 'sun', 'mon', 'tue', 'wed'],
            'gender' => 'male',
            'is_active' => true,
        ];
    }
}
