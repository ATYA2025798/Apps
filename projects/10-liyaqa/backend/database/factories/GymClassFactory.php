<?php

namespace Database\Factories;

use App\Models\GymClass;
use App\Models\Section;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GymClass> */
class GymClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'كروس فت',
            'trainer_id' => Trainer::factory(),
            'section_id' => Section::factory(),
            'weekday' => 6,
            'start_time' => '18:00',
            'duration_minutes' => 60,
            'capacity' => 12,
            'is_active' => true,
        ];
    }
}
