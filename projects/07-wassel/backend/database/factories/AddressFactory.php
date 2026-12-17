<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Customer;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Address> */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'zone_id' => Zone::factory(),
            'description' => 'قرب المسجد الكبير، العمارة الثالثة، الطابق الثاني',
            'uses_count' => 0,
        ];
    }
}
