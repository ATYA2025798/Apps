<?php

namespace App\Actions\Training;

use App\Models\Member;
use App\Models\User;
use App\Models\WorkoutPlan;

/** One current workout plan per member; the trainer replaces it (history is kept in the activity log). */
class SaveWorkoutPlan
{
    /** @param array{title: string, days: list<array{name: string, exercises: list<array<string, mixed>>}>, notes?: string|null} $data */
    public function handle(Member $member, User $by, array $data): WorkoutPlan
    {
        $days = array_map(fn ($d) => [
            'name' => $d['name'],
            'exercises' => array_map(fn ($e) => [
                'name' => $e['name'],
                'sets' => isset($e['sets']) ? (int) $e['sets'] : null,
                'reps' => isset($e['reps']) ? (string) $e['reps'] : null,
                'rest_sec' => isset($e['rest_sec']) ? (int) $e['rest_sec'] : null,
                'notes' => $e['notes'] ?? null,
            ], $d['exercises'] ?? []),
        ], $data['days']);

        return WorkoutPlan::query()->updateOrCreate(['member_id' => $member->id], [
            'trainer_id' => $by->trainer?->id,
            'title' => $data['title'],
            'days' => $days,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
