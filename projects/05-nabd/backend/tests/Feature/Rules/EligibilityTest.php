<?php

use App\Actions\Donations\RecordDonation;
use App\Domain\Eligibility\Eligibility;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Exceptions\BusinessRuleException;
use App\Support\Settings;

beforeEach(function () {
    $this->h = hospitalSetup();
    $this->record = fn ($donor, Component $c, string $date) => app(RecordDonation::class)
        ->handle($donor, $this->h['hospital']->id, $c, $date, $this->h['staff']);
});

it('is eligible when the donor never donated', function () {
    $d = donor();
    expect(Eligibility::isEligible($d))->toBeTrue()
        ->and(Eligibility::nextEligibleAt($d))->toBeNull()
        ->and(Eligibility::daysLeft($d))->toBe(0);
});

it('waits 56 days after whole blood by default', function () {
    $d = donor();
    ($this->record)($d, Component::Whole, '2026-12-01');
    $d->refresh();
    expect(Eligibility::nextEligibleAt($d)->toDateString())->toBe('2027-01-26')
        ->and(Eligibility::daysLeft($d))->toBe(40)
        ->and(Eligibility::isEligible($d))->toBeFalse();
});

it('uses the waiting period of each component (platelets 7, plasma 28)', function () {
    $p = donor();
    ($this->record)($p, Component::Platelets, '2026-12-10');
    expect(Eligibility::nextEligibleAt($p->refresh())->toDateString())->toBe('2026-12-17')
        ->and(Eligibility::isEligible($p))->toBeTrue(); // day 7 = today

    $q = donor();
    ($this->record)($q, Component::Plasma, '2026-12-10');
    expect(Eligibility::nextEligibleAt($q->refresh())->toDateString())->toBe('2027-01-07');
});

it('keeps the most restrictive date across donations (conservative rule)', function () {
    $d = donor();
    ($this->record)($d, Component::Whole, '2026-11-20');    // → 2027-01-15
    ($this->record)($d, Component::Platelets, '2026-12-15'); // → 2026-12-22
    expect(Eligibility::nextEligibleAt($d->refresh())->toDateString())->toBe('2027-01-15');
});

it('follows admin-edited waiting periods (standards differ between countries)', function () {
    $d = donor();
    ($this->record)($d, Component::Whole, '2026-12-01');
    Settings::put(['waiting_days_whole' => 90]);
    expect(Eligibility::nextEligibleAt($d->refresh())->toDateString())->toBe('2027-03-01');
});

it('clamps settings to safe bounds', function () {
    Settings::put(['waiting_days_whole' => 0, 'batch_size' => 100000, 'unknown' => 5]);
    expect(Settings::get('waiting_days_whole'))->toBe(1)->and(Settings::get('batch_size'))->toBe(500);
});

it('uses the self-reported last donation as a baseline (whole blood when the component is unknown)', function () {
    $d = donor(BloodType::APos, ['last_donation_at' => '2026-11-17']);
    expect(Eligibility::nextEligibleAt($d)->toDateString())->toBe('2027-01-12');
    $d->update(['last_donation_component' => Component::Platelets]);
    expect(Eligibility::isEligible($d->refresh()))->toBeTrue();
});

it('updates the donor last donation only when the new one is more recent', function () {
    $d = donor();
    ($this->record)($d, Component::Whole, '2026-12-01');
    ($this->record)($d, Component::Plasma, '2026-10-01');
    expect($d->refresh()->last_donation_at->toDateString())->toBe('2026-12-01')
        ->and($d->last_donation_component)->toBe(Component::Whole);
});

it('rejects donations dated in the future', function () {
    ($this->record)(donor(), Component::Whole, '2026-12-18');
})->throws(BusinessRuleException::class);
