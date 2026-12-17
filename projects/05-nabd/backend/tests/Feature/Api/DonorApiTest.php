<?php

use App\Actions\Donations\RecordDonation;
use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\CreateBloodRequest;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Donor;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->h = hospitalSetup();
});

function actingDonor(?Donor $donor = null): Donor
{
    $donor ??= donor();
    Sanctum::actingAs($donor->user, ['donor']);

    return $donor;
}

it('creates the profile on first PUT and rounds the location', function () {
    $user = asRole(Role::Donor);
    Sanctum::actingAs($user);
    $this->getJson('/api/v1/donor/profile')->assertUnprocessable()->assertJsonValidationErrors('profile');

    $this->putJson('/api/v1/donor/profile', [
        'name' => 'هالة الاختبار', 'gender' => 'female', 'birth_year' => 1995, 'blood_type' => 'AB-',
        'city' => 'النصيرات', 'lat' => 31.456789, 'lng' => 34.391234,
    ])->assertCreated()
        ->assertJsonPath('data.blood_type', 'AB-')
        ->assertJsonPath('data.lat', 31.46)
        ->assertJsonPath('data.lng', 34.39)
        ->assertJsonPath('data.available', true)
        ->assertJsonPath('data.notify_radius_km', 15)
        ->assertJsonPath('data.eligibility.eligible', true);

    expect($user->refresh()->name)->toBe('هالة الاختبار');
});

it('validates the profile', function () {
    Sanctum::actingAs(asRole(Role::Donor));
    $this->putJson('/api/v1/donor/profile', ['name' => 'x', 'gender' => 'other', 'birth_year' => 2015, 'blood_type' => 'C+', 'city' => 'باريس'])
        ->assertUnprocessable()->assertJsonValidationErrors(['name', 'gender', 'birth_year', 'blood_type', 'city']);
});

it('updates availability and radius', function () {
    $d = actingDonor();
    $this->putJson('/api/v1/donor/availability', ['available' => false])->assertOk()->assertJsonPath('data.available', false);
    $this->putJson('/api/v1/donor/profile', ['notify_radius_km' => 30])->assertOk()->assertJsonPath('data.notify_radius_km', 30);
    $this->putJson('/api/v1/donor/profile', ['notify_radius_km' => 500])->assertUnprocessable();
});

it('locks the self-reported last donation once hospitals confirmed donations', function () {
    $d = actingDonor();
    $this->putJson('/api/v1/donor/profile', ['last_donation_at' => '2026-11-01'])->assertOk();
    app(RecordDonation::class)->handle($d, $this->h['hospital']->id, Component::Whole, '2026-12-01', $this->h['staff']);
    $this->putJson('/api/v1/donor/profile', ['last_donation_at' => '2025-01-01'])
        ->assertUnprocessable()->assertJsonValidationErrors('last_donation_at');
});

it('returns the next eligible date for the countdown', function () {
    $d = actingDonor();
    app(RecordDonation::class)->handle($d, $this->h['hospital']->id, Component::Whole, '2026-12-07', $this->h['staff']);
    $this->getJson('/api/v1/donor/eligibility')->assertOk()
        ->assertJsonPath('data.eligible', false)
        ->assertJsonPath('data.next_eligible_at', '2027-02-01')
        ->assertJsonPath('data.days_left', 46)
        ->assertJsonPath('data.waiting_days_total', 56)
        ->assertJsonPath('data.waiting_days.whole', 56);
});

it('lists nearby compatible open requests from verified hospitals, most urgent first', function () {
    actingDonor(donor(BloodType::ONeg));
    $normal = bloodRequest($this->h['hospital'], BloodType::APos, ['urgency' => 'normal']);
    $critical = bloodRequest($this->h['hospital'], BloodType::BNeg, ['urgency' => 'critical']);
    bloodRequest($this->h['hospital'], BloodType::OPos, ['component' => Component::Plasma]); // O can't give plasma to... O+ yes → visible
    bloodRequest($this->h['hospital'], BloodType::APos, ['status' => RequestStatus::Fulfilled]);
    bloodRequest($this->h['hospital'], BloodType::APos, ['expires_at' => now()->subMinute()]);
    $far = hospitalSetup(['city' => 'رفح', 'lat' => 31.29, 'lng' => 34.25]);
    bloodRequest($far['hospital'], BloodType::APos);
    $unverified = hospitalSetup(verified: false);
    bloodRequest($unverified['hospital'], BloodType::APos);

    $res = $this->getJson('/api/v1/donor/requests/nearby')->assertOk();
    expect(collect($res->json('data'))->pluck('id')->first())->toBe($critical->id)
        ->and(collect($res->json('data'))->pluck('id'))->toContain($normal->id)->toHaveCount(3);
    $res->assertJsonPath('data.0.can_accept', true)->assertJsonPath('data.0.distance_km', 0)
        ->assertJsonPath('data.0.hospital.blood_bank_phone', $this->h['hospital']->blood_bank_phone)
        ->assertJsonPath('meta.eligible', true);
});

it('hides incompatible requests', function () {
    actingDonor(donor(BloodType::APos));
    bloodRequest($this->h['hospital'], BloodType::ONeg);
    $this->getJson('/api/v1/donor/requests/nearby')->assertOk()->assertJsonCount(0, 'data');
});

it('accepts and declines a request and shows my response', function () {
    actingDonor();
    $r = bloodRequest($this->h['hospital']);
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'accept'])->assertOk()->assertJsonPath('data.status', 'accepted');
    $this->getJson("/api/v1/donor/requests/{$r->id}")->assertOk()->assertJsonPath('data.my_response.status', 'accepted');
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'decline'])->assertOk()->assertJsonPath('data.status', 'declined');
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'maybe'])->assertUnprocessable();
});

it('explains when the waiting period is not over', function () {
    actingDonor(donor(BloodType::OPos, ['last_donation_at' => '2026-12-01']));
    $r = bloodRequest($this->h['hospital']);
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'accept'])
        ->assertUnprocessable()->assertJsonValidationErrors('eligibility');
});

it('returns 404 for an incompatible request', function () {
    actingDonor(donor(BloodType::ABPos));
    $r = bloodRequest($this->h['hospital'], BloodType::ONeg);
    $this->getJson("/api/v1/donor/requests/{$r->id}")->assertNotFound();
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'accept'])->assertNotFound();
});

it('lists my confirmed donations with the lives badge', function () {
    $d = actingDonor();
    foreach (['2026-12-01', '2026-06-01'] as $day) {
        app(RecordDonation::class)->handle($d, $this->h['hospital']->id, Component::Whole, $day, $this->h['staff']);
    }
    $other = donor();
    app(RecordDonation::class)->handle($other, $this->h['hospital']->id, Component::Whole, '2026-12-01', $this->h['staff']);

    $this->getJson('/api/v1/donor/donations')->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.donated_on', '2026-12-01')
        ->assertJsonPath('meta_stats.donations', 2)
        ->assertJsonPath('meta_stats.lives', 6);
});

it('keeps donors away from hospital endpoints', function () {
    actingDonor();
    $r = bloodRequest($this->h['hospital']);
    $this->getJson('/api/v1/requests')->assertForbidden();
    $this->postJson('/api/v1/requests', [])->assertForbidden();
    $this->getJson("/api/v1/requests/{$r->id}/responses")->assertForbidden();
});

it('serves in-app notifications for new matching requests', function () {
    $d = actingDonor();
    app(CreateBloodRequest::class)->handle([
        'blood_type' => 'O+', 'component' => 'whole', 'units_needed' => 1, 'urgency' => 'critical', 'patient_initials' => 'م.ع',
    ], $this->h['staff']);

    $res = $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('unread', 1)
        ->assertJsonPath('data.0.data.kind', 'new_request');
    expect($res->json('data.0.data.title'))->toContain("\u{2066}O+\u{2069}"); // LTR-isolated inside the Arabic title
    $this->postJson('/api/v1/notifications/read-all')->assertOk();
    $this->getJson('/api/v1/notifications')->assertJsonPath('unread', 0);
});

// ---- E2E regressions (2026-12-17) ----

it('keeps the original acceptance time when the same accept is replayed', function () {
    actingDonor();
    $r = bloodRequest($this->h['hospital']);
    $first = $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'accept'])->assertOk()->json('data.accepted_at');
    $this->travel(5)->minutes();
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'accept'])->assertOk()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonPath('data.accepted_at', $first);
});

it('does not let a donor rewrite their response once the request is closed', function () {
    $d = actingDonor();
    $r = bloodRequest($this->h['hospital']);
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'accept'])->assertOk();
    app(CloseRequest::class)->handle($r->refresh(), RequestStatus::Fulfilled);
    $this->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'decline'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');
    expect($r->responses()->where('donor_id', $d->id)->first()->status->value)->toBe('accepted');
});

it('returns validation errors in Arabic', function () {
    actingDonor();
    $r = bloodRequest($this->h['hospital']);
    $this->withHeader('Accept-Language', 'ar')
        ->postJson("/api/v1/requests/{$r->id}/respond", ['action' => 'maybe'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.action.0', 'قيمة الإجراء المختارة غير صحيحة.');
});
