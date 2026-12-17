<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return ['shop_id' => Shop::factory(), 'name' => fake()->randomElement(['ألبان', 'معلبات', 'منظفات', 'خضار']), 'sort' => 0];
    }
}
