<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Schedule> */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'weekday' => 'sat',
            'starts_at' => '09:00',
            'ends_at' => '13:00',
            'slot_minutes' => 15,
            'walk_in_capacity' => 10,
        ];
    }
}
