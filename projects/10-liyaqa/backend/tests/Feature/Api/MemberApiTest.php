<?php

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Measurement;
use App\Models\Plan;
use App\Models\Section;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

it('returns my membership card, subscription, credits and the door decision now', function () {
    $u = memberUser();
    subscribe($u->member, Plan::factory()->limited(8)->create(['max_freeze_days' => 7]), -5, 11);
    Sanctum::actingAs($u);
    $this->getJson('/api/v1/me/membership')->assertOk()
        ->assertJsonPath('data.card.qr_token', $u->member->qr_token)
        ->assertJsonPath('data.subscription.days_left', 12)
        ->assertJsonPath('data.subscription.class_credits.remaining', 8)
        ->assertJsonPath('data.door_now.result', 'allowed');
});

it('lists sessions of my section and mixed ones, with my booking', function () {
    $u = memberUser();
    subscribe($u->member);
    $mine = sessionIn($u->member->section);
    sessionIn(Section::factory()->women()->create());
    $mixed = sessionIn(Section::factory()->mixed()->create(), '2026-12-21 09:00');
    Sanctum::actingAs($u);
    $ids = collect($this->getJson('/api/v1/classes?from=2026-12-19&to=2026-12-25')->assertOk()->json('data'))->pluck('id');
    expect($ids->all())->toBe([$mine->id, $mixed->id]);
    $this->getJson('/api/v1/classes?from=2026-12-19&to=2026-12-01')->assertStatus(422);
});

it('books (201), repeats idempotently (200), lists and cancels', function () {
    $u = memberUser();
    subscribe($u->member);
    $s = sessionIn($u->member->section);
    Sanctum::actingAs($u);
    $uuid = (string) Str::uuid();
    $id = $this->postJson('/api/v1/bookings', ['class_session_id' => $s->id, 'client_uuid' => $uuid])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/bookings', ['class_session_id' => $s->id, 'client_uuid' => $uuid])->assertOk()->assertJsonPath('data.id', $id);
    $this->getJson('/api/v1/me/bookings')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.session.my_booking', null);
    $this->deleteJson("/api/v1/bookings/$id")->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.credit_refunded', true);
    $this->deleteJson("/api/v1/bookings/$id")->assertOk();
});

it('returns rule violations as 422 {message, errors}', function () {
    $u = memberUser();
    Sanctum::actingAs($u); // no subscription
    $s = sessionIn($u->member->section);
    $this->postJson('/api/v1/bookings', ['class_session_id' => $s->id, 'client_uuid' => (string) Str::uuid()])
        ->assertStatus(422)->assertJsonPath('message', __('liyaqa.errors.no_subscription_for_class'))->assertJsonStructure(['errors' => ['subscription']]);
    $this->postJson('/api/v1/bookings', ['client_uuid' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['class_session_id', 'client_uuid']);
});

it('returns my progress: measurements oldest first, plan and visits', function () {
    $u = memberUser();
    Measurement::create(['member_id' => $u->member->id, 'measured_on' => d(-30), 'weight_kg' => 90]);
    Measurement::create(['member_id' => $u->member->id, 'measured_on' => d(0), 'weight_kg' => 87.5, 'body_fat_pct' => 21.4]);
    Sanctum::actingAs($u);
    $this->getJson('/api/v1/me/progress')->assertOk()
        ->assertJsonPath('data.measurements.1.weight_kg', 87.5)->assertJsonPath('data.workout_plan', null);
});

it('never shows or cancels another member\'s booking (404)', function () {
    $a = memberUser();
    $b = memberUser($a->member->section);
    $sub = subscribe($b->member);
    $s = sessionIn($a->member->section);
    $booking = Booking::create(['class_session_id' => $s->id, 'member_id' => $b->member->id, 'subscription_id' => $sub->id, 'client_uuid' => (string) Str::uuid()]);
    Sanctum::actingAs($a);
    $this->deleteJson("/api/v1/bookings/{$booking->id}")->assertNotFound();
    expect($booking->refresh()->status)->toBe(BookingStatus::Booked);
    $this->getJson('/api/v1/me/bookings')->assertJsonCount(0, 'data');
});

it('forbids member endpoints to other roles and members without a record', function () {
    Sanctum::actingAs(reception());
    $this->getJson('/api/v1/me/membership')->assertForbidden();
    Sanctum::actingAs(userWithRole(Role::Member));
    $this->getJson('/api/v1/me/membership')->assertForbidden();
});
