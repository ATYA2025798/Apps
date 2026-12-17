<?php

use App\Enums\AppointmentStatus;

it('marks past unattended bookings as no-show and skips stale calls', function () {
    $s = clinicSetup();
    $past = book($s['doctor'], '09:00');
    $past->update(['date' => '2026-12-18']);
    $today = book($s['doctor'], '09:30');
    $this->artisan('eyadati:housekeeping')->expectsOutputToContain('no_show=1')->assertSuccessful();
    expect($past->refresh()->status)->toBe(AppointmentStatus::NoShow)->and($today->refresh()->status)->toBe(AppointmentStatus::Booked);
});
