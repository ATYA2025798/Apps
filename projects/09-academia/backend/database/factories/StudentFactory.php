<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ArabicNames::full(fake()->randomElement(['male', 'female'])),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'city' => fake()->randomElement(ArabicNames::REGIONS),
            'birth_date' => fake()->dateTimeBetween('-35 years', '-17 years')->format('Y-m-d'),
        ];
    }

    /** Student with an app login (phone = login). */
    public function withUser(): static
    {
        return $this->state(fn (array $a) => [
            'user_id' => User::factory()->studentUser()->create(['name' => $a['name'], 'phone' => $a['phone']])->id,
        ]);
    }
}
