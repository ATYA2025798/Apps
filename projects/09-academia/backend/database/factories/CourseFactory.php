<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Enums\Currency;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        $title = 'دورة '.fake()->unique()->numerify('تدريبية ###');

        return [
            'title' => $title,
            'slug' => Str::slug(fake()->unique()->bothify('course-####-??')),
            'description' => 'وصف تجريبي للدورة.',
            'category' => 'تقنية',
            'duration_hours' => 30,
            'price_minor' => 60000,
            'currency' => Currency::ILS,
            'status' => CourseStatus::Published,
            'min_attendance_pct' => 75,
            'min_grade_pct' => 60,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => CourseStatus::Draft]);
    }
}
