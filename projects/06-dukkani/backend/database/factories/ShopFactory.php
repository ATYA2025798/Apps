<?php

namespace Database\Factories;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shop> */
class ShopFactory extends Factory
{
    protected $model = Shop::class;

    public function definition(): array
    {
        return [
            'name' => 'بقالة '.fake()->randomElement(['الأمل', 'البركة', 'النور', 'السلام', 'الخير']),
            'phone' => '059'.fake()->numerify('#######'),
            'address' => 'غزة',
            'base_currency' => 'ILS',
        ];
    }
}
