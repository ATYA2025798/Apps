<?php

use App\Actions\Queue\CallNext;
use App\Actions\Queue\TicketTransition;
use App\Domain\Queue\WaitEstimator;
use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

it('marks past unattended bookings as no-show and skips stale calls', function () {
    $s = clinicSetup();
    $past = book($s['doctor'], '09:00');
    $past->update(['date' => '2026-12-18']);
    $today = book($s['doctor'], '09:30');
    $this->artisan('eyadati:housekeeping')->expectsOutputToContain('no_show=1')->assertSuccessful();
    expect($past->refresh()->status)->toBe(AppointmentStatus::NoShow)->and($today->refresh()->status)->toBe(AppointmentStatus::Booked);
});

it('closes yesterday\'s queue: the open visit ended, and those who waited unseen are not blamed as no-show', function () {
    $doctor = clinicSetup(['avg_visit_minutes' => 10])['doctor']->load('clinic');
    $in = checkIn(book($doctor, '09:00'), '08:50');
    $waited = checkIn(book($doctor, '09:15'), '08:51');
    app(CallNext::class)->handle($doctor);
    app(TicketTransition::class)->start($in);
    Date::setTestNow(CarbonImmutable::parse('2026-12-20 08:00', 'Asia/Gaza'));

    $this->artisan('eyadati:housekeeping')->assertSuccessful();
    expect($in->refresh()->status)->toBe(TicketStatus::Done)->and($in->appointment->status)->toBe(AppointmentStatus::Done)
        ->and($waited->refresh()->status)->toBe(TicketStatus::Skipped)->and($waited->appointment->status)->toBe(AppointmentStatus::Cancelled)
        ->and($waited->appointment->cancel_reason)->toBe(__('eyadati.not_seen', [], 'ar'))
        ->and(WaitEstimator::avgVisitMinutes($doctor))->toBe(10);
});
