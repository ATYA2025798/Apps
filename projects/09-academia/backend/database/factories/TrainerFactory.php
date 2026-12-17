<?php

namespace Database\Factories;

use App\Models\Trainer;
use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Trainer> */
class TrainerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ArabicNames::person(),
            'phone' => '056'.fake()->unique()->numerify('#######'),
            'specialty' => 'تطوير البرمجيات',
            'is_active' => true,
        ];
    }

    /** Trainer with a dashboard/app login. */
    public function withUser(): static
    {
        return $this->state(fn (array $a) => [
            'user_id' => User::factory()->trainerUser()->create(['name' => $a['name'], 'phone' => $a['phone']])->id,
        ]);
    }
}
