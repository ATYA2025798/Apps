<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\StudentLevel;
use App\Models\Circle;
use App\Models\Student;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ArabicNames::full('male'),
            'birth_date' => fake()->dateTimeBetween('-15 years', '-7 years')->format('Y-m-d'),
            'gender' => Gender::Male,
            'circle_id' => Circle::factory(),
            'parent_id' => null,
            'level' => StudentLevel::Beginner,
            'prior_pages' => 0,
            'joined_on' => now()->subMonths(3)->toDateString(),
            'is_active' => true,
        ];
    }
}
