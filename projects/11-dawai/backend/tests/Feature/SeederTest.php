<?php

use App\Models\ActiveIngredient;
use App\Models\AvailabilityAlert;
use App\Models\Batch;
use App\Models\Dispense;
use App\Models\ExchangeOffer;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SearchLog;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Clock;
use Database\Seeders\DatabaseSeeder;

it('seeds the fictional demo network with the volumes from the spec', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Pharmacy::count())->toBe(12)
        ->and(Pharmacy::where('public_listing', false)->count())->toBe(1)
        ->and(Medicine::count())->toBe(300)
        ->and(ActiveIngredient::count())->toBeGreaterThan(40)
        ->and(User::role('patient')->count())->toBe(40)
        ->and(ExchangeOffer::count())->toBe(8)
        ->and(AvailabilityAlert::count())->toBeGreaterThan(20)
        ->and(SearchLog::count())->toBeGreaterThan(1000)
        ->and(Dispense::where('dispensed_at', '<', now()->subDays(80))->exists())->toBeTrue()
        ->and(Batch::whereDate('expiry_date', '<', Clock::today())->exists())->toBeTrue()
        ->and(Batch::expiringWithin(30)->exists())->toBeTrue()
        ->and(Batch::where('quantity', '<', 0)->exists())->toBeFalse()
        ->and(Batch::whereDate('expiry_date', '<', Clock::today())->where('quantity', '>', 0)->exists())->toBeFalse();

    foreach (['0590000001' => 'admin', '0590000002' => 'pharmacy_owner', '0590000003' => 'pharmacist', '0590000004' => 'patient'] as $phone => $role) {
        expect(User::where('phone', $phone)->sole()->hasRole($role))->toBeTrue();
    }
    // ledger consistency on a sample
    foreach (Batch::inRandomOrder()->limit(50)->get() as $b) {
        expect((int) StockMovement::where('batch_id', $b->id)->sum('quantity'))->toBe($b->quantity);
    }
});
