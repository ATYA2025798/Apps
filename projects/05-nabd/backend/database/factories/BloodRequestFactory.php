<?php

namespace Database\Factories;

use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Models\BloodRequest;
use App\Models\Hospital;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodRequest>
 */
class BloodRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'hospital_id' => fn () => Hospital::factory()->verified()->create()->id,
            'blood_type' => BloodType::OPos,
            'component' => Component::Whole,
            'units_needed' => 2,
            'units_received' => 0,
            'urgency' => Urgency::Urgent,
            'patient_initials' => 'م.ع',
            'department' => 'الطوارئ',
            'expires_at' => now()->addDay(),
            'status' => RequestStatus::Open,
        ];
    }
}
