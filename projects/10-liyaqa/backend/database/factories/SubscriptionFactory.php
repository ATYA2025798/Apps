<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Clock;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        $today = Clock::today();

        return [
            'member_id' => Member::factory(),
            'plan_id' => Plan::factory(),
            'start_date' => Clock::addDays($today, -10),
            'end_date' => Clock::addDays($today, 19),
            'status' => SubscriptionStatus::Active,
            'price_minor' => 15000,
            'discount_minor' => 0,
            'currency' => Currency::ILS,
        ];
    }

    /** Running from $startOffset to $endOffset days relative to today. */
    public function window(int $startOffset, int $endOffset): static
    {
        $today = Clock::today();

        return $this->state(['start_date' => Clock::addDays($today, $startOffset), 'end_date' => Clock::addDays($today, $endOffset)]);
    }

    public function expired(): static
    {
        return $this->window(-40, -11)->state(['status' => SubscriptionStatus::Expired]);
    }
}
