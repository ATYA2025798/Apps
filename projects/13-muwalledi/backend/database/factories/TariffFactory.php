<?php

namespace Database\Factories;

use App\Enums\BillingType;
use App\Enums\SubscriberCategory;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tariff> */
class TariffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'billing_type' => BillingType::Metered,
            'category' => SubscriberCategory::Residential,
            'period_type' => null,
            'price_minor' => 2500,
            'currency' => 'ILS',
            'effective_from' => now()->subYear()->toDateString(),
        ];
    }
}
