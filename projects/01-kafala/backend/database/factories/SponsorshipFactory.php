<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\Frequency;
use App\Enums\SponsorshipStatus;
use App\Models\Orphan;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sponsorship> */
class SponsorshipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'orphan_id' => Orphan::factory(),
            'sponsor_id' => Sponsor::factory(),
            'amount_minor' => 5000,
            'currency' => Currency::USD,
            'frequency' => Frequency::Monthly,
            'start_date' => now()->subMonths(6)->startOfMonth()->toDateString(),
            'status' => SponsorshipStatus::Active,
            'share_percent' => 100,
        ];
    }
}
