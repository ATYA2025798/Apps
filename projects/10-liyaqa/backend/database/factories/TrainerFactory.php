<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Trainer> */
class TrainerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->withRole(Role::Trainer),
            'specialty' => fake()->randomElement(['كمال أجسام', 'لياقة عامة', 'كروس فت', 'يوغا', 'تأهيل إصابات']),
            'bio' => null,
            'is_active' => true,
        ];
    }
}
