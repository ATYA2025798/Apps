<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Raw batch row (no movement). Tests that need a consistent ledger use the ReceiveBatch action instead.
 *
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pharmacy_id' => Pharmacy::factory(),
            'medicine_id' => Medicine::factory(),
            'batch_no' => strtoupper(fake()->bothify('??####')),
            'expiry_date' => today()->addMonths(12)->toDateString(),
            'quantity' => 10,
            'reserved_qty' => 0,
            'purchase_price_minor' => 1000,
            'sale_price_minor' => 1500,
            'supplier' => 'مستودع تجريبي',
        ];
    }
}
