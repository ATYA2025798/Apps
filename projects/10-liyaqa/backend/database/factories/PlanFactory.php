<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'شهري',
            'duration_days' => 30,
            'price_minor' => 15000,
            'currency' => Currency::ILS,
            'class_limit' => null,
            'max_freeze_days' => 7,
            'is_active' => true,
        ];
    }

    public function limited(int $classes): static
    {
        return $this->state(['class_limit' => $classes]);
    }
}
