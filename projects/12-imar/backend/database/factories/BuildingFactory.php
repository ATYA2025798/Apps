<?php

namespace Database\Factories;

use App\Enums\BuildingType;
use App\Models\Area;
use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Building> */
class BuildingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'code' => 'B-'.fake()->unique()->numerify('######'),
            'area_id' => Area::factory(),
            'lat' => 31.45 + fake()->randomFloat(5, 0, 0.05),
            'lng' => 34.40 + fake()->randomFloat(5, 0, 0.05),
            'landmark' => 'قرب المدرسة',
            'floors_count' => 3,
            'type' => BuildingType::Residential,
        ];
    }
}
