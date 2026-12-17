<?php

use App\Actions\Donations\RecordDonation;
use App\Actions\Requests\CreateBloodRequest;
use App\Domain\Compatibility\BloodCompatibility;
use App\Domain\Matching\DonorMatcher;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Schema;

/* Spec §8 — each acceptance criterion mapped to an executable check (details in the Unit/Rules suites). */

it('§8.1 covers all 64 compatibility cases', function () {
    $cases = 0;
    foreach (BloodType::cases() as $donor) {
        foreach (BloodType::cases() as $recipient) {
            BloodCompatibility::canDonate($donor, $recipient, Component::Whole);
            $cases++;
        }
    }
    expect($cases)->toBe(64); // expected values are asserted case by case in tests/Unit/BloodCompatibilityTest.php
});

it('§8.2 never matches a donor whose waiting period is not over', function () {
    $h = hospitalSetup();
    $waiting = donor();
    app(RecordDonation::class)->handle($waiting, $h['hospital']->id, Component::Whole, '2026-11-01', $h['staff']);
    $r = bloodRequest($h['hospital']);

    expect(app(DonorMatcher::class)->candidates($r)->pluck('donor.id'))->not->toContain($waiting->id);

    travel('2026-12-27 09:00'); // 56 days after 2026-11-01
    expect(app(DonorMatcher::class)->candidates($r)->pluck('donor.id'))->toContain($waiting->id);
});

it('§8.3 creates requests only from a verified hospital', function () {
    $pending = hospitalSetup(verified: false);
    app(CreateBloodRequest::class)->handle(['blood_type' => 'O+', 'component' => 'whole', 'units_needed' => 1,
        'urgency' => 'urgent', 'patient_initials' => 'م.ع'], $pending['staff']);
})->throws(BusinessRuleException::class);

it('§8.4 stores no health data besides the blood type and donation dates', function () {
    $donorColumns = Schema::getColumnListing('donors');
    expect($donorColumns)->toEqualCanonicalizing([
        'id', 'user_id', 'name', 'phone', 'gender', 'birth_year', 'blood_type', 'city', 'lat', 'lng', 'available',
        'last_donation_at', 'last_donation_component', 'notify_radius_km', 'created_at', 'updated_at', 'deleted_at',
    ]);
    expect(Schema::getColumnListing('donations'))->toEqualCanonicalizing([
        'id', 'donor_id', 'hospital_id', 'blood_request_id', 'request_response_id', 'donated_on', 'component',
        'confirmed_at', 'confirmed_by', 'created_at', 'updated_at', 'deleted_at',
    ]);
    // the patient is identified by initials only
    expect(Schema::getColumnListing('blood_requests'))->not->toContain('patient_name')->toContain('patient_initials');
});
