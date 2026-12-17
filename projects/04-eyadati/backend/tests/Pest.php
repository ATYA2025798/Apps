<?php

use App\Actions\Booking\BookAppointment;
use App\Actions\Queue\CheckInAppointment;
use App\Enums\AppointmentSource;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Models\Schedule;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesSeeder::class);
        // Saturday 2026-12-19, 08:00 Gaza time — a working day for the default test schedule.
        Date::setTestNow(CarbonImmutable::parse('2026-12-19 08:00', 'Asia/Gaza'));
    })
    ->afterEach(fn () => Date::setTestNow())
    ->in('Feature');

function userWithRole(Role $role, array $attrs = []): User
{
    return User::factory()->create($attrs)->assignRole($role->value);
}

/**
 * A clinic with one doctor working every day 09:00–13:00 (15-minute slots, walk-in capacity 10),
 * its admin, receptionist, the doctor's login and a patient app user.
 *
 * @return array{clinic: Clinic, doctor: Doctor, admin: User, reception: User, doctorUser: User, patient: User}
 */
function clinicSetup(array $clinicAttrs = []): array
{
    $clinic = Clinic::factory()->create($clinicAttrs);
    $admin = userWithRole(Role::ClinicAdmin, ['clinic_id' => $clinic->id]);
    $reception = userWithRole(Role::Receptionist, ['clinic_id' => $clinic->id]);
    $doctorUser = userWithRole(Role::Doctor, ['clinic_id' => $clinic->id]);
    $patient = userWithRole(Role::Patient, ['email' => null]);
    $doctor = Doctor::factory()->create(['clinic_id' => $clinic->id, 'user_id' => $doctorUser->id, 'name' => 'د. اختبار']);
    foreach (['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'] as $day) {
        Schedule::factory()->create(['doctor_id' => $doctor->id, 'weekday' => $day, 'starts_at' => '09:00', 'ends_at' => '13:00', 'slot_minutes' => 15, 'walk_in_capacity' => 10]);
    }

    return compact('clinic', 'doctor', 'admin', 'reception', 'doctorUser', 'patient');
}

/** Book a slot for a fictional patient (phone generated from the time). */
function book(Doctor $doctor, string $time, ?string $date = null, array $over = []): Appointment
{
    $date ??= Clock::today();

    return app(BookAppointment::class)->handle($over + [
        'doctor_id' => $doctor->id, 'date' => $date, 'time' => $time,
        'name' => 'مريض '.$time, 'phone' => '0597'.str_pad(str_replace(':', '', $time), 6, '0', STR_PAD_LEFT),
    ], AppointmentSource::Phone)['appointment'];
}

/** Move the clock to a local Gaza time today. */
function at(string $time): void
{
    Date::setTestNow(CarbonImmutable::parse(Clock::today().' '.$time, 'Asia/Gaza'));
}

function checkIn(Appointment $a, ?string $time = null): QueueTicket
{
    if ($time) {
        at($time);
    }

    return app(CheckInAppointment::class)->handle($a);
}
