<?php

namespace Database\Factories;

use App\Enums\Unit;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Ean13;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $cost = fake()->numberBetween(100, 2000);

        return [
            'shop_id' => Shop::factory(),
            'name' => fake()->randomElement(['أرز', 'سكر', 'زيت', 'حليب', 'شاي', 'عدس', 'معكرونة']).' '.fake()->numberBetween(1, 999),
            'barcode' => Ean13::make('729'.fake()->unique()->numerify('#########')),
            'unit' => Unit::Piece,
            'sold_by_weight' => false,
            'cost_minor' => $cost,
            'price_minor' => (int) round($cost * 1.25),
            'stock_milli' => 50_000,
            'low_stock_milli' => 5_000,
            'is_active' => true,
        ];
    }

    public function byWeight(): static
    {
        return $this->state(['unit' => Unit::Kilo, 'sold_by_weight' => true]);
    }
}
