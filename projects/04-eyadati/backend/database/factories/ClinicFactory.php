<?php

namespace Database\Factories;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Clinic> */
class ClinicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'عيادة '.fake()->randomElement(['الشفاء', 'الرحمة', 'الأمل', 'السلام', 'النور']).' '.fake()->numberBetween(1, 99),
            'slug' => Str::lower(Str::random(10)),
            'address' => 'غزة - '.fake()->randomElement(['الرمال', 'النصر', 'تل الهوا']),
            'phone' => '08'.fake()->numerify('#######'),
            'working_hours' => 'السبت–الخميس 9:00–17:00',
            'avg_visit_minutes' => 12,
            'walk_in_every' => 2,
            'late_grace_minutes' => 15,
            'no_show_minutes' => 10,
            'booking_days_ahead' => 14,
            'display_key' => Str::random(32),
        ];
    }
}
