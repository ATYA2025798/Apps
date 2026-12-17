<?php

namespace Database\Factories;

use App\Enums\BoqUnit;
use App\Models\BoqItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BoqItem> */
class BoqItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('XX-##'),
            'category' => 'masonry',
            'description_ar' => 'بند تجريبي',
            'description_en' => 'Test item',
            'unit' => BoqUnit::M2,
            'unit_price' => 1000,
            'currency' => 'USD',
            'is_active' => true,
        ];
    }
}
