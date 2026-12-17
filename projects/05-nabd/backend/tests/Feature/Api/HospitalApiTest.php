<?php

use App\Actions\Requests\RespondToRequest;
use App\Enums\BloodType;
use App\Models\BloodRequest;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->h = hospitalSetup();
    $this->payload = ['blood_type' => 'A-', 'component' => 'whole', 'units_needed' => 2, 'urgency' => 'critical',
        'patient_initials' => 'ف.ر', 'department' => 'الطوارئ', 'expires_in_hours' => 12];
});

it('creates a request from a verified hospital and notifies matches', function () {
    donor(BloodType::ONeg);
    donor(BloodType::APos); // not compatible with A-
    Sanctum::actingAs($this->h['staff']);

    $res = $this->postJson('/api/v1/requests', $this->payload)->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.units_remaining', 2)
        ->assertJsonPath('data.hospital.id', $this->h['hospital']->id)
        ->assertJsonPath('meta.notified', 1);
    expect(BloodRequest::query()->find($res->json('data.id'))->expires_at->toIso8601String())->toBe(now()->addHours(12)->toIso8601String());
});

it('refuses requests from an unverified hospital (acceptance §8.3)', function () {
    $pending = hospitalSetup(verified: false);
    Sanctum::actingAs($pending['staff']);
    $this->postJson('/api/v1/requests', $this->payload)->assertForbidden();
    expect(BloodRequest::query()->count())->toBe(0);
});

it('validates requests and keeps patient data to initials', function () {
    Sanctum::actingAs($this->h['staff']);
    $this->postJson('/api/v1/requests', ['blood_type' => 'X', 'component' => 'blood', 'units_needed' => 0, 'urgency' => 'now',
        'patient_initials' => 'محمد أحمد علي'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['blood_type', 'component', 'units_needed', 'urgency', 'patient_initials']);
    $this->postJson('/api/v1/requests', $this->payload + ['hospital_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('hospital_id');
});

it('is idempotent on client_uuid', function () {
    Sanctum::actingAs($this->h['staff']);
    $p = $this->payload + ['client_uuid' => 'a3bb189e-8bf9-3888-9912-ace4e6543002'];
    $this->postJson('/api/v1/requests', $p)->assertCreated();
    $this->postJson('/api/v1/requests', $p)->assertOk();
    expect(BloodRequest::query()->count())->toBe(1);
});

it('lists only its own hospital requests, with updated_since', function () {
    $mine = bloodRequest($this->h['hospital']);
    $other = hospitalSetup();
    bloodRequest($other['hospital']);
    Sanctum::actingAs($this->h['staff']);

    $this->getJson('/api/v1/requests')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
    $this->getJson('/api/v1/requests?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/requests?status=fulfilled')->assertJsonCount(0, 'data');
});

it('forbids another hospital from viewing, cancelling or confirming', function () {
    $r = bloodRequest($this->h['hospital']);
    $resp = app(RespondToRequest::class)->handle(donor(), $r, 'accept');
    $other = hospitalSetup();
    Sanctum::actingAs($other['staff']);

    $this->getJson("/api/v1/requests/{$r->id}")->assertForbidden();
    $this->getJson("/api/v1/requests/{$r->id}/responses")->assertForbidden();
    $this->postJson("/api/v1/requests/{$r->id}/cancel")->assertForbidden();
    $this->postJson("/api/v1/responses/{$resp->id}/confirm-donation")->assertForbidden();
});

it('shows donor contact only to the hospital and only after acceptance', function () {
    $r = bloodRequest($this->h['hospital']);
    $accepted = donor();
    $declined = donor();
    app(RespondToRequest::class)->handle($accepted, $r, 'accept');
    app(RespondToRequest::class)->handle($declined, $r, 'decline');
    Sanctum::actingAs($this->h['staff']);

    $data = collect($this->getJson("/api/v1/requests/{$r->id}/responses")->assertOk()->json('data'));
    expect($data->firstWhere('status', 'accepted')['donor']['phone'])->toBe($accepted->phone)
        ->and($data->firstWhere('status', 'declined'))->not->toHaveKey('donor');
});

it('walks a response through arrived → confirm-donation and fulfils the request', function () {
    $r = bloodRequest($this->h['hospital'], BloodType::OPos, ['units_needed' => 1]);
    $resp = app(RespondToRequest::class)->handle(donor(), $r, 'accept');
    Sanctum::actingAs($this->h['staff']);

    $this->postJson("/api/v1/responses/{$resp->id}/arrived")->assertOk()->assertJsonPath('data.status', 'arrived');
    $this->postJson("/api/v1/responses/{$resp->id}/confirm-donation", ['donated_on' => '2026-12-17'])->assertOk()->assertJsonPath('data.status', 'donated');
    $this->getJson("/api/v1/requests/{$r->id}")->assertJsonPath('data.status', 'fulfilled')->assertJsonPath('data.units_received', 1);
    $this->postJson("/api/v1/responses/{$resp->id}/confirm-donation")->assertUnprocessable();
});

it('records no-shows and cancels requests', function () {
    $r = bloodRequest($this->h['hospital']);
    $resp = app(RespondToRequest::class)->handle(donor(), $r, 'accept');
    Sanctum::actingAs($this->h['staff']);

    $this->postJson("/api/v1/responses/{$resp->id}/no-show")->assertOk()->assertJsonPath('data.status', 'no_show');
    $this->postJson("/api/v1/requests/{$r->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->postJson("/api/v1/requests/{$r->id}/cancel")->assertForbidden();
});

it('lets the admin create a request for a chosen verified hospital', function () {
    Sanctum::actingAs(admin());
    $this->postJson('/api/v1/requests', $this->payload)->assertUnprocessable()->assertJsonValidationErrors('hospital_id');
    $this->postJson('/api/v1/requests', $this->payload + ['hospital_id' => $this->h['hospital']->id])->assertCreated();
    $pending = hospitalSetup(verified: false);
    $this->postJson('/api/v1/requests', $this->payload + ['hospital_id' => $pending['hospital']->id])
        ->assertUnprocessable()->assertJsonValidationErrors('hospital_id');
});
