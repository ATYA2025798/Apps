<?php

namespace Database\Factories;

use App\Enums\GroupStatus;
use App\Models\Course;
use App\Models\Group;
use App\Models\Trainer;
use App\Support\Clock;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Group> */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        $today = Clock::now();

        return [
            'code' => 'G-'.fake()->unique()->numerify('####'),
            'course_id' => Course::factory(),
            'trainer_id' => Trainer::factory()->withUser(),
            'start_date' => $today->subWeeks(2)->toDateString(),
            'end_date' => $today->addWeeks(4)->toDateString(),
            'days' => [$today->isoWeekday()],
            'start_time' => '16:00',
            'end_time' => '18:00',
            'capacity' => 20,
            'status' => GroupStatus::Running,
        ];
    }
}
