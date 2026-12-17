<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Shop;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'name' => ArabicNames::person(),
            'phone' => '059'.fake()->numerify('#######'),
            'credit_limit_minor' => 50_000,
        ];
    }

    public function unlimited(): static
    {
        return $this->state(['credit_limit_minor' => null]);
    }
}
