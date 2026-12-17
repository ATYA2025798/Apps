<?php

use App\Actions\Queue\CallNext;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = clinicSetup();
    Sanctum::actingAs($this->s['patient']);
});

function bookPayload(array $s, array $over = []): array
{
    return $over + ['doctor_id' => $s['doctor']->id, 'date' => '2026-12-19', 'time' => '09:30', 'client_uuid' => (string) Str::uuid()];
}

it('lists clinics, doctors and slots (GET clinics/{id}/doctors, doctors/{id}/slots)', function () {
    $this->getJson('/api/v1/clinics')->assertOk()->assertJsonPath('data.0.id', $this->s['clinic']->id);
    $this->getJson("/api/v1/clinics/{$this->s['clinic']->id}/doctors")->assertOk()
        ->assertJsonPath('data.0.name', 'د. اختبار')->assertJsonCount(7, 'data.0.working_days');
    $this->getJson("/api/v1/doctors/{$this->s['doctor']->id}/slots?date=2026-12-19")->assertOk()
        ->assertJsonCount(16, 'data')->assertJsonPath('data.0', ['time' => '09:00', 'available' => true]);
    $this->getJson("/api/v1/doctors/{$this->s['doctor']->id}/slots?date=19-12-2026")->assertStatus(422);
});

it('books an appointment (POST appointments) for the signed-in patient, idempotently', function () {
    $payload = bookPayload($this->s);
    $r = $this->postJson('/api/v1/appointments', $payload)->assertCreated()
        ->assertJsonPath('data.status', 'booked')->assertJsonPath('data.time', '09:30')->assertJsonPath('data.can_cancel', true);
    $this->postJson('/api/v1/appointments', $payload)->assertOk()->assertJsonPath('data.id', $r->json('data.id'));

    $a = Appointment::query()->find($r->json('data.id'));
    expect($a->source->value)->toBe('app')->and($a->patient->phone)->toBe($this->s['patient']->phone)
        ->and($a->patient->user_id)->toBe($this->s['patient']->id);
});

it('rejects a taken slot and invalid input', function () {
    book($this->s['doctor'], '09:30');
    $this->postJson('/api/v1/appointments', bookPayload($this->s))->assertStatus(422)->assertJsonValidationErrors('time');
    $this->postJson('/api/v1/appointments', ['doctor_id' => 999, 'date' => 'x', 'time' => '9'])->assertStatus(422)
        ->assertJsonValidationErrors(['doctor_id', 'date', 'time']);
});

it('lists and cancels my appointments (DELETE appointments/{id})', function () {
    $id = $this->postJson('/api/v1/appointments', bookPayload($this->s))->json('data.id');
    $this->getJson('/api/v1/appointments?scope=upcoming')->assertOk()->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/appointments/{$id}")->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->deleteJson("/api/v1/appointments/{$id}")->assertForbidden()
        // E2E 2026-12-17: the reason is the localised one, not Laravel's English "This action is unauthorized."
        ->assertJsonPath('message', __('eyadati.errors.not_cancellable'));
});

it('cannot see or cancel another patient\'s appointment', function () {
    $other = book($this->s['doctor'], '10:00');
    $this->getJson("/api/v1/appointments/{$other->id}")->assertForbidden();
    $this->deleteJson("/api/v1/appointments/{$other->id}")->assertNotFound();
    expect($other->refresh()->status)->toBe(AppointmentStatus::Booked);
    $this->getJson('/api/v1/appointments')->assertJsonCount(0, 'data');
});

it('supports updated_since for sync', function () {
    $this->postJson('/api/v1/appointments', bookPayload($this->s));
    $this->getJson('/api/v1/appointments?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/appointments?updated_since='.urlencode(now()->subMinute()->toIso8601String()))->assertJsonCount(1, 'data');
});

it('shows my ticket: number, current number, people before me, estimated wait (GET me/queue)', function () {
    $mine = $this->postJson('/api/v1/appointments', bookPayload($this->s, ['time' => '09:15']))->json('data.id');
    $this->getJson('/api/v1/me/queue')->assertOk()->assertJsonCount(0, 'tickets')
        ->assertJsonPath('awaiting_check_in.0.id', $mine);

    checkIn(book($this->s['doctor'], '09:00'), '08:50');
    checkIn(Appointment::query()->find($mine), '08:52');
    at('09:00');
    app(CallNext::class)->handle($this->s['doctor']->load('clinic'));

    $this->getJson('/api/v1/me/queue')->assertOk()
        ->assertJsonPath('tickets.0.number', 2)
        ->assertJsonPath('tickets.0.current_number', 1)
        ->assertJsonPath('tickets.0.ahead', 1)
        ->assertJsonPath('tickets.0.eta_minutes', 12)
        ->assertJsonPath('tickets.0.status', 'waiting')
        ->assertJsonPath('tickets.0.channel', "queue.{$this->s['doctor']->id}.2026-12-19")
        ->assertJsonPath('poll_seconds', 15);
});

it('keeps patients out of doctor endpoints', function () {
    $this->getJson('/api/v1/doctor/queue')->assertForbidden();
    $this->postJson('/api/v1/doctor/queue/next')->assertForbidden();
});

it('lists my notifications', function () {
    Patient::query()->create(['clinic_id' => $this->s['clinic']->id, 'user_id' => $this->s['patient']->id, 'name' => 'x', 'phone' => '0591212121']);
    $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('unread', 0);
});
