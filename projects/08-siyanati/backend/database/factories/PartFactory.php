<?php

namespace Database\Factories;

use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Part> */
class PartFactory extends Factory
{
    public function definition(): array
    {
        $cost = fake()->numberBetween(20, 300) * 100;

        return [
            'name' => 'شاشة '.fake()->randomElement(['Galaxy A14', 'iPhone 11', 'Redmi Note 12']),
            'sku' => strtoupper(fake()->unique()->bothify('PRT-####')),
            'compatible_models' => ['Galaxy A14'],
            'cost_price' => $cost,
            'sell_price' => (int) round($cost * 1.5),
            'quantity' => 10,
            'min_quantity' => 2,
        ];
    }
}
