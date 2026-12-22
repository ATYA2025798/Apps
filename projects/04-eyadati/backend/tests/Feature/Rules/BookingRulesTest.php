<?php

use App\Actions\Booking\BookAppointment;
use App\Actions\Booking\CancelAppointment;
use App\Domain\Booking\SlotFinder;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\ScheduleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->s = clinicSetup();
    $this->finder = app(SlotFinder::class);
});

it('lists the slots of the weekly schedule (09:00–13:00, 15 min = 16 slots)', function () {
    $slots = $this->finder->slots($this->s['doctor'], '2026-12-19');
    expect($slots)->toHaveCount(16)
        ->and($slots[0])->toBe(['time' => '09:00', 'available' => true])
        ->and(end($slots)['time'])->toBe('12:45');
});

it('marks booked and past slots unavailable', function () {
    book($this->s['doctor'], '09:30');
    at('10:05');
    $slots = collect($this->finder->slots($this->s['doctor'], '2026-12-19'))->keyBy('time');
    expect($slots['09:30']['available'])->toBeFalse()
        ->and($slots['10:00']['available'])->toBeFalse() // already started
        ->and($slots['10:15']['available'])->toBeTrue();
});

it('returns no slots on a day off, outside the booking window, or in the past', function () {
    ScheduleException::query()->create(['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-20', 'type' => 'day_off']);
    expect($this->finder->slots($this->s['doctor'], '2026-12-20'))->toBe([])
        ->and($this->finder->slots($this->s['doctor'], '2027-02-01'))->toBe([])
        ->and($this->finder->slots($this->s['doctor'], '2026-12-18'))->toBe([]);
});

it('shifts the first bookable slot by a doctor delay and honours custom hours', function () {
    ScheduleException::query()->create(['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-20', 'type' => 'delay', 'delay_minutes' => 45]);
    ScheduleException::query()->create(['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-21', 'type' => 'custom_hours', 'starts_at' => '15:00', 'ends_at' => '16:00']);
    expect($this->finder->slots($this->s['doctor'], '2026-12-20')[0]['time'])->toBe('09:45')
        ->and(array_column($this->finder->slots($this->s['doctor'], '2026-12-21'), 'time'))->toBe(['15:00', '15:15', '15:30', '15:45']);
});

it('books a slot and frees it again on cancel', function () {
    $a = book($this->s['doctor'], '09:00');
    expect($a->status)->toBe(AppointmentStatus::Booked)->and($a->slot_key)->toBe($this->s['doctor']->id.':2026-12-19:09:00')
        ->and($a->code)->toHaveLength(8);

    app(CancelAppointment::class)->handle($a);
    expect($a->refresh()->status)->toBe(AppointmentStatus::Cancelled)->and($a->slot_key)->toBeNull()
        ->and($this->finder->isAvailable($this->s['doctor'], '2026-12-19', '09:00'))->toBeTrue();
    expect(book($this->s['doctor'], '09:00', over: ['phone' => '0591111111'])->exists)->toBeTrue();
});

// Acceptance criterion §8: no double booking for the same slot.
it('refuses a second booking of the same slot (no double booking)', function () {
    book($this->s['doctor'], '09:15');
    expect(fn () => book($this->s['doctor'], '09:15', over: ['phone' => '0592222222']))
        ->toThrow(BusinessRuleException::class, __('eyadati.errors.slot_unavailable'));
    expect(Appointment::query()->where('time', '09:15')->count())->toBe(1);
});

it('the unique slot_key index rejects a concurrent insert that skipped the check (DB lock of last resort)', function () {
    $first = book($this->s['doctor'], '09:45');
    expect(fn () => Appointment::query()->create($first->only(['clinic_id', 'doctor_id', 'date', 'time', 'source', 'status', 'slot_key']) + [
        'patient_id' => $first->patient_id, 'code' => 'RACE0001',
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('turns a lost race into a clean "slot taken" error (concurrency test)', function () {
    // Simulate two receptionists: the slot looks free to request B (stale availability check)
    // while request A's row is already committed. The unique index must stop B.
    $finder = Mockery::mock(SlotFinder::class)->makePartial();
    $finder->shouldReceive('isAvailable')->andReturn(true);
    app()->instance(SlotFinder::class, $finder);

    book($this->s['doctor'], '10:00');
    expect(fn () => app(BookAppointment::class)->handle([
        'doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-19', 'time' => '10:00', 'name' => 'ب', 'phone' => '0593333333',
    ], AppointmentSource::Web))->toThrow(BusinessRuleException::class, __('eyadati.errors.slot_taken'));
    expect(Appointment::query()->where('time', '10:00')->count())->toBe(1);
});

it('is idempotent by client_uuid', function () {
    $uuid = (string) Str::uuid();
    $a = book($this->s['doctor'], '11:00', over: ['client_uuid' => $uuid]);
    $r = app(BookAppointment::class)->handle(['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-19', 'time' => '11:15', 'phone' => '0590000000', 'client_uuid' => $uuid], AppointmentSource::App);
    expect($r['created'])->toBeFalse()->and($r['appointment']->id)->toBe($a->id);
});

it('allows one active appointment per patient per doctor per day', function () {
    book($this->s['doctor'], '09:00', over: ['phone' => '0594444444', 'name' => 'سلمى']);
    expect(fn () => book($this->s['doctor'], '12:00', over: ['phone' => '0594444444', 'name' => ' سلمى ']))
        ->toThrow(BusinessRuleException::class, __('eyadati.errors.already_booked_day'));
});

it('reuses the patient row for the same phone in the same clinic', function () {
    $a = book($this->s['doctor'], '09:00', over: ['phone' => '0595555555', 'name' => 'سلمى']);
    $b = book($this->s['doctor'], '09:00', '2026-12-20', ['phone' => '0595555555', 'name' => 'اسم آخر']);
    expect($b->patient_id)->toBe($a->patient_id)->and($b->patient->name)->toBe('سلمى');
});

it('cannot cancel an appointment that is already checked in', function () {
    $a = book($this->s['doctor'], '09:00');
    checkIn($a, '08:55');
    expect(fn () => app(CancelAppointment::class)->handle($a->refresh()))->toThrow(BusinessRuleException::class);
});
