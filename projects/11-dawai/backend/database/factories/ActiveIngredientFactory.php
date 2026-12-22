<?php

namespace Database\Factories;

use App\Models\ActiveIngredient;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActiveIngredient> */
class ActiveIngredientFactory extends Factory
{
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 999999);

        return ['name' => "Ingredient {$n}", 'name_ar' => "مادة {$n}"];
    }
}
