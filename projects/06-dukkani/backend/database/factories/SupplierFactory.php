<?php

namespace Database\Factories;

use App\Models\Shop;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Supplier> */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return ['shop_id' => Shop::factory(), 'name' => 'مورد '.fake()->numberBetween(1, 99), 'phone' => '059'.fake()->numerify('#######')];
    }
}
