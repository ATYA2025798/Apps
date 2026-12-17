<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InventoryItem> */
class InventoryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['أرز', 'عدس', 'برغل', 'زيت', 'ملح', 'بصل', 'طحين', 'سكر', 'معكرونة', 'فاصولياء', 'حمص', 'صلصة طماطم', 'دجاج مجمد', 'بهارات', 'غاز طبخ']).' '.fake()->numerify('#'),
            'unit' => 'كغ',
            'quantity' => '100.000',
            'alert_threshold' => '20.000',
        ];
    }
}
