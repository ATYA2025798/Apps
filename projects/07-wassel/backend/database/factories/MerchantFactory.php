<?php

namespace Database\Factories;

use App\Enums\FeePayer;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Merchant> */
class MerchantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'متجر '.fake()->unique()->numberBetween(1, 9999),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'pickup_address' => 'شارع تجريبي، قرب الدوار',
            'fee_override' => null,
            'default_fee_payer' => FeePayer::Customer,
            'is_active' => true,
        ];
    }
}
