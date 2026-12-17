<?php

namespace Database\Factories;

use App\Models\Customer;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ArabicNames::person(),
            'phone' => fake()->unique()->numerify('059#######'),
        ];
    }
}
