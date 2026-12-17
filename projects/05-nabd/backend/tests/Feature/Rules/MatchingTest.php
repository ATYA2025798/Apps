<?php

use App\Actions\Donations\RecordDonation;
use App\Actions\Requests\CreateBloodRequest;
use App\Actions\Requests\NotifyNextBatch;
use App\Domain\Matching\DonorMatcher;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Models\RequestNotification;
use App\Notifications\NewBloodRequest;
use App\Support\Settings;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->h = hospitalSetup();
    $this->match = fn ($request) => app(DonorMatcher::class)->candidates($request)->map(fn ($m) => $m['donor']->id)->all();
});

it('matches only compatible blood types', function () {
    $oNeg = donor(BloodType::ONeg);
    $aPos = donor(BloodType::APos);
    $bPos = donor(BloodType::BPos);
    $r = bloodRequest($this->h['hospital'], BloodType::APos);

    expect(($this->match)($r))->toEqualCanonicalizing([$oNeg->id, $aPos->id]);
});

it('excludes unavailable donors and inactive accounts', function () {
    $ok = donor();
    donor(BloodType::OPos, ['available' => false]);
    $blocked = donor();
    $blocked->user->update(['is_active' => false]);

    expect(($this->match)(bloodRequest($this->h['hospital'])))->toBe([$ok->id]);
});

it('excludes a donor whose waiting period is not over (acceptance §8.2)', function () {
    $waiting = donor();
    $ready = donor();
    app(RecordDonation::class)->handle($waiting, $this->h['hospital']->id, Component::Whole, '2026-12-01', $this->h['staff']);

    expect(($this->match)(bloodRequest($this->h['hospital'])))->toBe([$ready->id]);
});

it('respects each donor radius and falls back to the same city without coordinates', function () {
    $near = donor(BloodType::OPos, ['lat' => 31.53, 'lng' => 34.46]);                                  // ~1.5 km
    $far = donor(BloodType::OPos, ['city' => 'خانيونس', 'lat' => 31.34, 'lng' => 34.30, 'notify_radius_km' => 15]); // ~25 km
    $farWide = donor(BloodType::OPos, ['city' => 'خانيونس', 'lat' => 31.34, 'lng' => 34.30, 'notify_radius_km' => 30]);
    $sameCityNoGps = donor(BloodType::OPos, ['lat' => null, 'lng' => null]);
    donor(BloodType::OPos, ['city' => 'رفح', 'lat' => null, 'lng' => null]);

    expect(($this->match)(bloodRequest($this->h['hospital'])))->toBe([$near->id, $farWide->id, $sameCityNoGps->id]);
});

it('orders by distance, then by the oldest last donation', function () {
    $recent = donor(BloodType::OPos, ['last_donation_at' => '2026-09-01']);
    $never = donor();
    $older = donor(BloodType::OPos, ['last_donation_at' => '2026-01-01']);
    $closer = donor(BloodType::OPos, ['lat' => 31.52, 'lng' => 34.45]);
    $closer->update(['lat' => 31.52, 'lng' => 34.45]);
    foreach ([$recent, $never, $older] as $d) {
        $d->update(['lat' => 31.53, 'lng' => 34.45]);
    }

    expect(($this->match)(bloodRequest($this->h['hospital'])))->toBe([$closer->id, $never->id, $older->id, $recent->id]);
});

it('notifies the first 20 at creation, the next 20 after 15 minutes, never the same donor twice', function () {
    Notification::fake();
    $donors = collect(range(1, 45))->map(fn () => donor());

    $request = app(CreateBloodRequest::class)->handle([
        'blood_type' => 'O+', 'component' => 'whole', 'units_needed' => 3, 'urgency' => 'critical',
        'patient_initials' => 'م.ع', 'expires_in_hours' => 24,
    ], $this->h['staff'])['request'];

    expect(RequestNotification::query()->where('blood_request_id', $request->id)->count())->toBe(20)
        ->and($request->last_batch_no)->toBe(1);
    Notification::assertSentTimes(NewBloodRequest::class, 20);

    // too early: nothing happens
    travel('2026-12-17 10:10');
    $this->artisan('nabd:tick')->assertSuccessful();
    expect(RequestNotification::query()->count())->toBe(20);

    travel('2026-12-17 10:15');
    $this->artisan('nabd:tick')->assertSuccessful();
    expect(RequestNotification::query()->count())->toBe(40)
        ->and(RequestNotification::query()->distinct()->count('donor_id'))->toBe(40)
        ->and($request->refresh()->last_batch_no)->toBe(2);

    travel('2026-12-17 10:31');
    $this->artisan('nabd:tick')->assertSuccessful();
    expect(RequestNotification::query()->count())->toBe(45);
});

it('stops batching once the units are complete', function () {
    Notification::fake();
    collect(range(1, 25))->each(fn () => donor());
    $request = bloodRequest($this->h['hospital'], BloodType::OPos, ['units_needed' => 1]);
    app(NotifyNextBatch::class)->handle($request);
    $request->update(['units_received' => 1]);

    travel('2026-12-17 10:20');
    expect(NotifyNextBatch::isDue($request->refresh()))->toBeFalse();
    $this->artisan('nabd:tick');
    expect(RequestNotification::query()->count())->toBe(20);
});

it('uses the batch size and interval from the settings', function () {
    Notification::fake();
    Settings::put(['batch_size' => 5, 'batch_interval_minutes' => 30]);
    collect(range(1, 12))->each(fn () => donor());
    $request = bloodRequest($this->h['hospital']);

    expect(app(NotifyNextBatch::class)->handle($request))->toBe(5);
    travel('2026-12-17 10:20');
    expect(NotifyNextBatch::isDue($request->refresh()))->toBeFalse();
    travel('2026-12-17 10:30');
    expect(NotifyNextBatch::isDue($request->refresh()))->toBeTrue();
});

it('matches plasma requests with the reversed ABO table', function () {
    $ab = donor(BloodType::ABPos);
    donor(BloodType::ONeg);
    $r = bloodRequest($this->h['hospital'], BloodType::BPos, ['component' => Component::Plasma]);

    expect(($this->match)($r))->toBe([$ab->id]);
});
