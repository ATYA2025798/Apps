<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Measurement;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

function trainee(User $trainer): Member
{
    $m = Member::factory()->create(['health_notes' => 'ركبة']);
    $trainer->trainer->members()->attach($m);
    subscribe($m);

    return $m;
}

it('lists only my trainees and shows their detail', function () {
    $t = trainerUser();
    $mine = trainee($t);
    Member::factory()->create();
    Sanctum::actingAs($t);
    $this->getJson('/api/v1/trainer/members')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
    $this->getJson("/api/v1/trainer/members/{$mine->id}")->assertOk()->assertJsonPath('data.health_notes', 'ركبة');
});

it('adds measurements idempotently and validates them', function () {
    $t = trainerUser();
    $m = trainee($t);
    Sanctum::actingAs($t);
    $body = ['measured_on' => d(0), 'weight_kg' => 82.4, 'body_fat_pct' => 19.5, 'circumferences' => ['waist' => 86, 'nonsense' => 30], 'client_uuid' => (string) Str::uuid()];
    $this->postJson("/api/v1/trainer/members/{$m->id}/measurements", $body)->assertCreated()->assertJsonPath('data.circumferences', ['waist' => 86]);
    $this->postJson("/api/v1/trainer/members/{$m->id}/measurements", $body)->assertOk();
    expect(Measurement::count())->toBe(1);
    $this->postJson("/api/v1/trainer/members/{$m->id}/measurements", ['measured_on' => d(5), 'weight_kg' => 5])->assertStatus(422)
        ->assertJsonValidationErrors(['measured_on', 'weight_kg']);
});

it('replaces the workout plan', function () {
    $t = trainerUser();
    $m = trainee($t);
    Sanctum::actingAs($t);
    $plan = ['title' => 'تضخيم', 'days' => [['name' => 'اليوم 1', 'exercises' => [['name' => 'سكوات', 'sets' => 4, 'reps' => '8']]]]];
    $this->putJson("/api/v1/trainer/members/{$m->id}/workout-plan", $plan)->assertOk()->assertJsonPath('data.days.0.exercises.0.sets', 4);
    $this->putJson("/api/v1/trainer/members/{$m->id}/workout-plan", ['title' => 'تنشيف'] + $plan)->assertOk();
    expect($m->workoutPlan()->count())->toBe(1)->and($m->workoutPlan->title)->toBe('تنشيف');
    $this->putJson("/api/v1/trainer/members/{$m->id}/workout-plan", ['title' => 'x', 'days' => []])->assertStatus(422);
});

it('cannot touch members of another trainer (404)', function () {
    $t = trainerUser();
    $stranger = trainee(trainerUser());
    Sanctum::actingAs($t);
    $this->getJson("/api/v1/trainer/members/{$stranger->id}")->assertNotFound();
    $this->postJson("/api/v1/trainer/members/{$stranger->id}/measurements", ['measured_on' => d(0), 'weight_kg' => 80])->assertNotFound();
    $this->putJson("/api/v1/trainer/members/{$stranger->id}/workout-plan", ['title' => 'x', 'days' => [['name' => 'a', 'exercises' => [['name' => 'b']]]]])->assertNotFound();
});

it('lists my sessions of the day with bookings and marks attendance', function () {
    $t = trainerUser();
    $m = trainee($t);
    $s = sessionIn($m->section, '2026-12-19 10:15', trainer: $t->trainer);
    $b = Booking::create(['class_session_id' => $s->id, 'member_id' => $m->id, 'subscription_id' => $m->subscriptionOn()->id, 'client_uuid' => (string) Str::uuid()]);
    sessionIn($m->section, '2026-12-19 12:00'); // someone else's
    Sanctum::actingAs($t);
    $this->getJson('/api/v1/trainer/sessions?date=2026-12-19')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.bookings.0.member.id', $m->id);
    $this->postJson("/api/v1/trainer/sessions/{$s->id}/attendance", ['marks' => [['booking_id' => $b->id, 'attended' => true]]])
        ->assertOk()->assertJsonPath('data.0.status', 'attended');
    expect($b->refresh()->status)->toBe(BookingStatus::Attended);

    $foreign = sessionIn($m->section, '2026-12-19 10:20');
    $this->postJson("/api/v1/trainer/sessions/{$foreign->id}/attendance", ['marks' => [['booking_id' => $b->id, 'attended' => true]]])->assertNotFound();
});

it('is closed to members and reception', function () {
    Sanctum::actingAs(memberUser());
    $this->getJson('/api/v1/trainer/members')->assertForbidden();
    Sanctum::actingAs(reception());
    $this->getJson('/api/v1/trainer/sessions')->assertForbidden();
});
