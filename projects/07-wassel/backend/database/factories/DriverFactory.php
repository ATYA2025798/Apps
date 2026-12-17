<?php

namespace Database\Factories;

use App\Enums\DriverStatus;
use App\Enums\VehicleType;
use App\Models\Driver;
use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Driver> */
class DriverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ArabicNames::person('male'),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'vehicle_type' => VehicleType::Motorcycle,
            'status' => DriverStatus::Available,
            'commission_percent' => 40,
            'is_active' => true,
        ];
    }

    /** With a driver login (role driver) sharing the same phone. */
    public function withUser(): static
    {
        return $this->afterCreating(function (Driver $d) {
            $u = User::factory()->driverUser()->create(['name' => $d->name, 'phone' => $d->phone, 'email' => null]);
            $d->user_id = $u->id;
            $d->save();
        });
    }

    public function offline(): static
    {
        return $this->state(['status' => DriverStatus::Offline]);
    }
}
