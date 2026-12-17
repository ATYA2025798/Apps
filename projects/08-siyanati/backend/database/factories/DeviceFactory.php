<?php

namespace Database\Factories;

use App\Enums\DeviceType;
use App\Models\Customer;
use App\Models\Device;
use Database\Support\DeviceCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Device> */
class DeviceFactory extends Factory
{
    public function definition(): array
    {
        $brand = array_rand(DeviceCatalog::MODELS);

        return [
            'customer_id' => Customer::factory(),
            'type' => DeviceType::Phone,
            'brand' => $brand,
            'model' => fake()->randomElement(DeviceCatalog::MODELS[$brand]),
            'imei' => DeviceCatalog::imei(),
            'color' => fake()->randomElement(DeviceCatalog::COLORS),
        ];
    }
}
