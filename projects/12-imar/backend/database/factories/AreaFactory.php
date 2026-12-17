<?php

namespace Database\Factories;

use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Area> */
class AreaFactory extends Factory
{
    public function definition(): array
    {
        $lat = 31.45 + fake()->randomFloat(4, 0, 0.05);
        $lng = 34.40 + fake()->randomFloat(4, 0, 0.05);

        return [
            'governorate' => 'محافظة الساحل',
            'name' => 'حي '.fake()->unique()->numerify('###'),
            'code' => strtoupper(fake()->unique()->bothify('??#')),
            'center_lat' => $lat,
            'center_lng' => $lng,
            'polygon' => null,
        ];
    }
}
