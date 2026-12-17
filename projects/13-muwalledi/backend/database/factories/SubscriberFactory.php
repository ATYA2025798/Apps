<?php

namespace Database\Factories;

use App\Enums\BillingType;
use App\Enums\SubscriberCategory;
use App\Enums\SubscriberStatus;
use App\Models\Line;
use App\Models\Meter;
use App\Models\Subscriber;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subscriber> — metered subscribers get a meter starting at 1000. */
class SubscriberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_no' => 'S'.fake()->unique()->numerify('#####'),
            'name' => ArabicNames::person(),
            'phone' => '059'.fake()->numerify('#######'),
            'address' => ArabicNames::region(),
            'line_id' => Line::factory(),
            'category' => SubscriberCategory::Residential,
            'billing_type' => BillingType::Metered,
            'contracted_amperes' => null,
            'status' => SubscriberStatus::Active,
            'route_order' => fake()->numberBetween(1, 500),
        ];
    }

    public function ampere(int $amperes = 5): static
    {
        return $this->state(['billing_type' => BillingType::Ampere, 'contracted_amperes' => $amperes]);
    }

    public function flat(): static
    {
        return $this->state(['billing_type' => BillingType::Flat]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Subscriber $s) {
            if ($s->billing_type === BillingType::Metered && ! $s->meters()->exists()) {
                Meter::query()->create([
                    'subscriber_id' => $s->id,
                    'serial' => 'M'.$s->id.'-'.fake()->unique()->numerify('####'),
                    'start_reading' => 1000,
                    'digits' => 6,
                    'installed_at' => now()->subYear()->toDateString(),
                ]);
            }
        });
    }
}
