<?php

namespace Database\Factories;

use App\Models\DistributionPoint;
use App\Models\Household;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Household> */
class HouseholdFactory extends Factory
{
    public function definition(): array
    {
        return [
            'card_number' => 'TK'.fake()->unique()->numerify('#####'),
            'head_name' => ArabicNames::full(fake()->boolean(70) ? 'male' : 'female'),
            'phone' => fake()->boolean(80) ? '059'.fake()->numerify('#######') : null,
            'members_count' => fake()->numberBetween(1, 11),
            'default_point_id' => DistributionPoint::factory(),
            'status' => 'active',
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => 'suspended']);
    }
}
