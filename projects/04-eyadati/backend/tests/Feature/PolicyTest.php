<?php

use App\Actions\Queue\AddWalkIn;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\User;

beforeEach(function () {
    $this->s = clinicSetup();
    $this->appt = book($this->s['doctor'], '09:00');
    $this->ticket = app(AddWalkIn::class)->handle($this->s['doctor']->load('clinic'));
    $this->foreign = Clinic::factory()->create();
    $this->foreignAdmin = userWithRole(Role::ClinicAdmin, ['clinic_id' => $this->foreign->id]);
});

it('clinic admin manages everything in their clinic', function () {
    $u = $this->s['admin'];
    expect($u->can('update', $this->s['clinic']))->toBeTrue()
        ->and($u->can('create', Doctor::class))->toBeTrue()
        ->and($u->can('update', $this->s['doctor']))->toBeTrue()
        ->and($u->can('manageSchedules', $this->s['doctor']))->toBeTrue()
        ->and($u->can('delete', $this->appt->patient))->toBeTrue()
        ->and($u->can('viewAny', User::class))->toBeTrue()
        ->and($u->can('update', $this->s['reception']))->toBeTrue()
        ->and($u->can('delete', $u))->toBeFalse()
        ->and($u->can('delete', $this->ticket))->toBeFalse();
});

it('reception runs the front office but cannot change doctors, schedules, users or settings', function () {
    $u = $this->s['reception'];
    expect($u->can('create', Appointment::class))->toBeTrue()
        ->and($u->can('update', $this->appt))->toBeTrue()
        ->and($u->can('cancel', $this->appt))->toBeTrue()
        ->and($u->can('operate', $this->ticket))->toBeTrue()
        ->and($u->can('operateQueue', $this->s['doctor']))->toBeTrue()
        ->and($u->can('manageExceptions', $this->s['doctor']))->toBeTrue()
        ->and($u->can('create', Patient::class))->toBeTrue()
        ->and($u->can('update', $this->s['doctor']))->toBeFalse()
        ->and($u->can('manageSchedules', $this->s['doctor']))->toBeFalse()
        ->and($u->can('viewAny', User::class))->toBeFalse()
        ->and($u->can('update', $this->s['clinic']))->toBeFalse()
        ->and($u->can('delete', $this->appt))->toBeFalse();
});

it('a doctor operates only his own queue and sees only his appointments', function () {
    $u = $this->s['doctorUser'];
    $other = Doctor::factory()->create(['clinic_id' => $this->s['clinic']->id]);
    expect($u->can('operateQueue', $this->s['doctor']))->toBeTrue()
        ->and($u->can('operate', $this->ticket))->toBeTrue()
        ->and($u->can('view', $this->appt))->toBeTrue()
        ->and($u->can('operateQueue', $other))->toBeFalse()
        ->and($u->can('update', $this->appt))->toBeFalse()
        ->and($u->can('viewAny', Patient::class))->toBeFalse()
        ->and(Appointment::query()->visibleTo($u)->count())->toBe(1);
});

it('a patient sees and cancels only their own booked appointments', function () {
    $u = $this->s['patient'];
    $mine = book($this->s['doctor'], '10:00', over: ['phone' => $u->phone]);
    $mine->patient->update(['user_id' => $u->id]);
    expect($u->can('view', $mine))->toBeTrue()->and($u->can('cancel', $mine))->toBeTrue()
        ->and($u->can('view', $this->appt))->toBeFalse()->and($u->can('cancel', $this->appt))->toBeFalse()
        ->and($u->can('operate', $this->ticket))->toBeFalse()
        ->and($u->can('viewAny', Appointment::class))->toBeFalse();
});

it('nobody crosses clinics', function () {
    $u = $this->foreignAdmin;
    $schedule = Schedule::query()->where('doctor_id', $this->s['doctor']->id)->first();
    $exception = ScheduleException::query()->create(['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-25', 'type' => 'day_off']);
    expect($u->can('view', $this->s['clinic']))->toBeFalse()
        ->and($u->can('update', $this->s['doctor']))->toBeFalse()
        ->and($u->can('update', $schedule))->toBeFalse()
        ->and($u->can('delete', $exception))->toBeFalse()
        ->and($u->can('view', $this->appt))->toBeFalse()
        ->and($u->can('operate', $this->ticket))->toBeFalse()
        ->and($u->can('update', $this->s['reception']))->toBeFalse()
        ->and(Appointment::query()->visibleTo($u)->count())->toBe(0)
        ->and(Patient::query()->visibleTo($u)->count())->toBe(0);
});

it('a deactivated staff account loses access', function () {
    $this->s['reception']->update(['is_active' => false]);
    expect($this->s['reception']->can('update', $this->appt))->toBeFalse()
        ->and($this->s['reception']->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});
