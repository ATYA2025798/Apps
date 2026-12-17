<?php

use App\Enums\BillingType;
use App\Enums\ReadingFlag;
use App\Enums\Role;
use App\Enums\ServiceOrderType;
use App\Models\Announcement;
use App\Models\Bill;
use App\Models\CollectionSession;
use App\Models\Line;
use App\Models\MeterReading;
use App\Models\PowerSource;
use App\Models\ServiceOrder;
use App\Models\Subscriber;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('seeds a consistent demo (scaled down) through the real business rules', function () {
    config(['muwalledi.seed_scale' => 0.06]);
    $this->seed(DatabaseSeeder::class);

    expect(PowerSource::count())->toBe(2)->and(Line::count())->toBe(6)
        ->and(User::role(Role::Collector->value)->count())->toBe(3)
        ->and(Subscriber::count())->toBe(24)
        ->and(Subscriber::query()->distinct()->pluck('billing_type')->map->value->sort()->values()->all())->toBe(['ampere', 'flat', 'metered'])
        ->and(Bill::count())->toBeGreaterThan(40)
        ->and(CollectionSession::count())->toBeGreaterThan(0)
        ->and(Announcement::count())->toBe(2)
        ->and(ServiceOrder::query()->where('type', ServiceOrderType::Disconnect->value)->count())->toBeLessThanOrEqual(5);

    // Every subscriber balance equals billed − paid ± fees/adjustments (ledger integrity).
    foreach (Subscriber::all() as $s) {
        $billed = (int) $s->bills()->sum('amount_minor');
        $paid = (int) $s->payments()->sum('amount_minor');
        $fees = (int) $s->ledgerEntries()->whereIn('type', ['reconnect_fee', 'adjustment'])->sum('amount_minor');
        expect($s->balance())->toBe($billed - $paid + $fees);
    }
    // Demo logins exist and the subscriber login owns a metered account.
    $demo = User::where('phone', '0590000010')->first();
    expect($demo->subscriber->billing_type)->toBe(BillingType::Metered)
        ->and(MeterReading::query()->where('flag', '!=', ReadingFlag::Rollover->value)->whereNotNull('photo_path')->exists())->toBeTrue();
});
