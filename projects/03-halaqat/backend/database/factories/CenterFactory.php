<?php

namespace Database\Factories;

use App\Models\Center;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Center> */
class CenterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'مركز '.fake()->randomElement(['النور', 'الهدى', 'الفرقان', 'التقوى', 'الإيمان', 'البيان']).' '.fake()->unique()->numberBetween(1, 999),
            'address' => ArabicNames::region(),
            'phone' => '059'.fake()->numerify('#######'),
        ];
    }
}
