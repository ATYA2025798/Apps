<?php

namespace Database\Factories;

use App\Enums\SessionStatus;
use App\Models\DeliverySession;
use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<DeliverySession> */
class DeliverySessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'agent_id' => User::factory()->agent(),
            'date' => now()->toDateString(),
            'region' => ArabicNames::region(),
            'status' => SessionStatus::Open,
        ];
    }
}
