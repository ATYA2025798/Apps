<?php

use App\Actions\Queue\AddWalkIn;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Doctor;
use App\Models\QueueTicket;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->s = clinicSetup();
    Sanctum::actingAs($this->s['doctorUser']);
});

it('shows the doctor queue state', function () {
    checkIn(book($this->s['doctor'], '09:00', over: ['name' => 'سعيد']), '08:50');
    $this->getJson('/api/v1/doctor/queue')->assertOk()
        ->assertJsonPath('waiting_count', 1)->assertJsonPath('waiting.0.patient_name', 'سعيد')
        ->assertJsonPath('current_ticket', null)->assertJsonPath('poll_seconds', 15);
});

it('POST doctor/queue/next calls, then start, then next finishes and calls', function () {
    $a = checkIn(book($this->s['doctor'], '09:00'), '08:50');
    $b = checkIn(book($this->s['doctor'], '09:15'), '08:51');
    at('09:00');
    $this->postJson('/api/v1/doctor/queue/next')->assertOk()->assertJsonPath('called_number', 1)
        ->assertJsonPath('current_ticket.status', 'called');
    $this->postJson('/api/v1/doctor/queue/next')->assertStatus(422)->assertJsonPath('message', __('eyadati.errors.already_called'));
    $this->postJson("/api/v1/doctor/queue/tickets/{$a->id}/start")->assertOk()->assertJsonPath('current_ticket.status', 'serving');
    at('09:11');
    $this->postJson('/api/v1/doctor/queue/next')->assertOk()->assertJsonPath('finished_number', 1)->assertJsonPath('called_number', 2);
    $this->postJson("/api/v1/doctor/queue/tickets/{$b->id}/recall")->assertOk()->assertJsonPath('current.recalls', 1);
    $this->postJson("/api/v1/doctor/queue/tickets/{$b->id}/skip")->assertOk()->assertJsonPath('current_ticket', null);
    expect($b->refresh()->status)->toBe(TicketStatus::Skipped);
});

it('finishes the last visit without calling anyone', function () {
    $a = checkIn(book($this->s['doctor'], '09:00'), '08:50');
    at('09:00');
    $this->postJson('/api/v1/doctor/queue/next');
    $this->postJson("/api/v1/doctor/queue/tickets/{$a->id}/start");
    $this->postJson("/api/v1/doctor/queue/tickets/{$a->id}/finish")->assertOk()->assertJsonPath('done_count', 1);
    $this->postJson('/api/v1/doctor/queue/next')->assertOk()->assertJsonPath('called_number', null);
});

it('cannot operate another doctor\'s tickets', function () {
    $other = Doctor::factory()->create(['clinic_id' => $this->s['clinic']->id]);
    $other->schedules()->create(['weekday' => 'sat', 'starts_at' => '09:00', 'ends_at' => '12:00', 'slot_minutes' => 15, 'walk_in_capacity' => 5]);
    $t = app(AddWalkIn::class)->handle($other->load('clinic'));
    $this->postJson("/api/v1/doctor/queue/tickets/{$t->id}/skip")->assertNotFound();
    expect($t->refresh()->status)->toBe(TicketStatus::Waiting);
});

it('a doctor login without a doctor profile gets a clear error', function () {
    Sanctum::actingAs(userWithRole(Role::Doctor, ['clinic_id' => $this->s['clinic']->id]));
    $this->getJson('/api/v1/doctor/queue')->assertStatus(422)->assertJsonPath('message', __('eyadati.errors.no_doctor_profile'));
});

it('a doctor cannot use patient endpoints', function () {
    $this->getJson('/api/v1/me/queue')->assertForbidden();
    $this->postJson('/api/v1/appointments', [])->assertForbidden();
    expect(QueueTicket::count())->toBe(0);
});
