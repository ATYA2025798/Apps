<?php

namespace Database\Factories;

use App\Models\CookingBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CookingBatch> */
class CookingBatchFactory extends Factory
{
    public const DISHES = ['مقلوبة دجاج', 'مجدرة', 'أرز بالعدس', 'فاصولياء مع أرز', 'شوربة عدس', 'معكرونة بالصلصة', 'بازيلاء مع أرز', 'مفتول', 'كبسة دجاج', 'ملوخية مع أرز'];

    public function definition(): array
    {
        $portions = fake()->numberBetween(300, 700);

        return [
            'date' => now('Asia/Gaza')->toDateString(),
            'dish' => fake()->randomElement(self::DISHES),
            'portions_cooked' => $portions,
            'total_cost_minor' => $portions * fake()->numberBetween(350, 700),
            'currency' => 'ILS',
            'status' => 'planned',
        ];
    }
}
