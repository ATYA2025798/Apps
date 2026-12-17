<?php

namespace Database\Factories;

use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExchangeRate> */
class ExchangeRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'from_currency' => 'USD',
            'to_currency' => 'ILS',
            'rate' => '3.650000',
            'date' => now()->subMonths(12)->toDateString(),
        ];
    }
}
