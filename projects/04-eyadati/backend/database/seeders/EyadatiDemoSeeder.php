<?php

namespace Database\Seeders;

use App\Actions\Booking\BookAppointment;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Enums\Weekday;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\QueueTicket;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Support\ArabicNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Spec §7: one clinic with 3 doctors, a week of schedules, 200 patients and 30 days of appointments and
 * queue tickets with realistic times, plus a live queue "today" and bookings for the coming week.
 * Every name and phone number is fictional (random combinations; phones in the 0599xxxxxx demo range).
 */
class EyadatiDemoSeeder extends Seeder
{
    private const SATURDAY_TO_THURSDAY = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu'];

    public function run(): void
    {
        mt_srand(4040);
        $password = Hash::make('password');

        $clinic = Clinic::query()->create([
            'name' => 'مجمع عيادات الشفاء التخصصي (تجريبي)',
            'slug' => 'shifa-demo',
            'address' => 'غزة - الرمال، شارع تجريبي 12',
            'phone' => '0820000000',
            'working_hours' => 'السبت–الخميس 9:00–19:00',
            'avg_visit_minutes' => 12,
            'walk_in_every' => 2,
            'display_key' => 'demo-display-key-change-me-000001',
        ]);

        $users = [];
        foreach (DemoUsersSeeder::USERS as [$phone, $name, $email, $role]) {
            $users[$role->value] = User::query()->create([
                'name' => $name, 'phone' => $phone, 'email' => $email, 'password' => $password,
                'clinic_id' => $role === Role::Patient ? null : $clinic->id,
            ])->assignRole($role->value);
        }

        $doctors = [
            $this->doctor($clinic, $users['doctor'], 'د. سامي الحلبي', 'طب عام', 4000, '1',
                [['09:00', '13:00', 15, 12], ['16:00', '19:00', 15, 8]], self::SATURDAY_TO_THURSDAY),
            $this->doctor($clinic, $this->doctorUser($clinic, '0590000011', 'د. ريم النجار', $password), 'د. ريم النجار', 'أطفال', 5000, '2',
                [['10:00', '15:00', 20, 10]], self::SATURDAY_TO_THURSDAY),
            $this->doctor($clinic, $this->doctorUser($clinic, '0590000012', 'د. خالد الشامي', $password), 'د. خالد الشامي', 'باطنية', 7000, '3',
                [['09:00', '14:00', 15, 6]], ['sun', 'tue', 'thu']),
        ];

        $patients = [];
        for ($i = 0; $i < 200; $i++) {
            $patients[] = Patient::query()->create([
                'clinic_id' => $clinic->id,
                'name' => ArabicNames::full(mt_rand(0, 1) ? 'male' : 'female'),
                'phone' => sprintf('0599%06d', $i + 1),
                'birth_year' => mt_rand(0, 9) < 6 ? mt_rand(1950, 2022) : null,
            ]);
        }
        // The demo patient account books from the app and appears in the queue today.
        $demoPatient = Patient::query()->create([
            'clinic_id' => $clinic->id, 'user_id' => $users['patient']->id,
            'name' => 'مريض تجريبي', 'phone' => '0590000004', 'birth_year' => 1990,
        ]);

        $today = Clock::now()->startOfDay();
        // A doctor delay today and a day off next week — to show exceptions.
        ScheduleException::query()->create(['doctor_id' => $doctors[1]->id, 'date' => $today->addDays(3)->toDateString(), 'type' => 'day_off', 'note' => 'إجازة (تجريبي)']);

        DB::transaction(function () use ($doctors, $patients, $today) {
            for ($d = 30; $d >= 1; $d--) {
                $this->pastDay($doctors, $patients, $today->subDays($d));
            }
        });
        $this->today($doctors, $patients, $demoPatient, $users['receptionist']);
        $this->upcoming($doctors, $patients, $today);
    }

    private function doctorUser(Clinic $clinic, string $phone, string $name, string $password): User
    {
        return User::query()->create(['name' => $name, 'phone' => $phone, 'password' => $password, 'clinic_id' => $clinic->id])
            ->assignRole(Role::Doctor->value);
    }

    /** @param list<array{0: string, 1: string, 2: int, 3: int}> $blocks @param list<string> $days */
    private function doctor(Clinic $clinic, User $user, string $name, string $specialty, int $fee, string $room, array $blocks, array $days): Doctor
    {
        $doctor = Doctor::query()->create([
            'clinic_id' => $clinic->id, 'user_id' => $user->id, 'name' => $name, 'specialty' => $specialty,
            'fee' => $fee, 'currency' => 'ILS', 'room' => $room, 'is_active' => true,
        ]);
        foreach ($days as $day) {
            foreach ($blocks as [$from, $to, $len, $cap]) {
                Schedule::query()->create(['doctor_id' => $doctor->id, 'weekday' => $day, 'starts_at' => $from, 'ends_at' => $to, 'slot_minutes' => $len, 'walk_in_capacity' => $cap]);
            }
        }

        return $doctor;
    }

    /** @return list<array{time: string, at: CarbonImmutable}> */
    private function daySlots(Doctor $doctor, CarbonImmutable $day): array
    {
        $out = [];
        foreach ($doctor->schedules->where('weekday', Weekday::fromDate($day)) as $s) {
            $t = CarbonImmutable::parse($day->toDateString().' '.$s->starts_at, Clock::TZ);
            $end = CarbonImmutable::parse($day->toDateString().' '.$s->ends_at, Clock::TZ);
            for (; $t->addMinutes($s->slot_minutes)->lessThanOrEqualTo($end); $t = $t->addMinutes($s->slot_minutes)) {
                $out[] = ['time' => $t->format('H:i'), 'at' => $t];
            }
        }

        return $out;
    }

    /** @param list<Doctor> $doctors @param list<Patient> $patients */
    private function pastDay(array $doctors, array $patients, CarbonImmutable $day): void
    {
        foreach ($doctors as $doctor) {
            $slots = $this->daySlots($doctor->loadMissing('schedules'), $day);
            if ($slots === []) {
                continue;
            }
            $fill = mt_rand(55, 85);
            $arrivals = [];
            foreach ($slots as $slot) {
                if (mt_rand(1, 100) > $fill) {
                    continue;
                }
                $roll = mt_rand(1, 100);
                $status = $roll <= 7 ? AppointmentStatus::Cancelled : ($roll <= 15 ? AppointmentStatus::NoShow : AppointmentStatus::Done);
                $a = $this->appointment($doctor, $patients[array_rand($patients)], $day, $slot['time'], $status, $slot['at']->subDays(mt_rand(1, 10)));
                if ($status === AppointmentStatus::Done) {
                    $arrivals[] = ['at' => $slot['at']->addMinutes(mt_rand(-15, 12)), 'appointment' => $a];
                }
            }
            $first = $slots[0]['at'];
            $last = end($slots)['at'];
            for ($w = mt_rand(3, 8); $w > 0; $w--) {
                $arrivals[] = ['at' => $first->addMinutes(mt_rand(0, (int) $first->diffInMinutes($last))), 'appointment' => null];
            }
            usort($arrivals, fn ($x, $y) => $x['at'] <=> $y['at']);

            $clock = $first;
            $number = 0;
            foreach ($arrivals as $arr) {
                $called = $arr['at']->max($clock)->addMinutes(mt_rand(0, 3));
                $served = $called->addMinutes(mt_rand(1, 3));
                $done = $served->addMinutes(mt_rand(7, 20));
                $clock = $done;
                $patient = $arr['appointment']?->patient ?? (mt_rand(0, 1) ? $patients[array_rand($patients)] : null);
                QueueTicket::query()->create([
                    'clinic_id' => $doctor->clinic_id, 'doctor_id' => $doctor->id, 'date' => $day->toDateString(), 'number' => ++$number,
                    'appointment_id' => $arr['appointment']?->id, 'patient_id' => $patient?->id,
                    'kind' => $arr['appointment'] ? TicketKind::Appointment : TicketKind::WalkIn,
                    'status' => TicketStatus::Done,
                    'checked_in_at' => $arr['at']->utc(), 'called_at' => $called->utc(), 'served_at' => $served->utc(), 'done_at' => $done->utc(),
                    'created_at' => $arr['at']->utc(), 'updated_at' => $done->utc(),
                ]);
            }
        }
    }

    private function appointment(Doctor $doctor, Patient $patient, CarbonImmutable $day, string $time, AppointmentStatus $status, CarbonImmutable $createdAt, ?AppointmentSource $source = null): Appointment
    {
        $sources = [AppointmentSource::App, AppointmentSource::Web, AppointmentSource::Web, AppointmentSource::Phone];
        $holds = in_array($status, AppointmentStatus::active(), true) || $status === AppointmentStatus::Done || $status === AppointmentStatus::NoShow;

        return Appointment::query()->create([
            'clinic_id' => $doctor->clinic_id, 'doctor_id' => $doctor->id, 'patient_id' => $patient->id,
            'date' => $day->toDateString(), 'time' => $time,
            'source' => $source ?? $sources[array_rand($sources)], 'status' => $status,
            'slot_key' => $holds ? Appointment::slotKey($doctor->id, $day->toDateString(), $time) : null,
            'code' => BookAppointment::code(),
            'cancelled_at' => $status === AppointmentStatus::Cancelled ? $createdAt->addDay()->utc() : null,
            'created_at' => $createdAt->utc(), 'updated_at' => $createdAt->utc(),
        ]);
    }

    /**
     * A live queue for each doctor relative to "now", whatever time the seeder runs:
     * some patients done, one in the doctor's room, several waiting (appointments + walk-ins), more booked later.
     *
     * @param  list<Doctor>  $doctors  @param list<Patient> $patients
     */
    private function today(array $doctors, array $patients, Patient $demoPatient, User $reception): void
    {
        $now = Clock::now();
        $day = $now->startOfDay();
        $base = $now->subMinutes($now->minute % 15)->subMinutes(90);
        if ($base->lessThan($day)) {
            $base = $day;
        }
        foreach ($doctors as $di => $doctor) {
            $number = 0;
            // 4 done, 1 serving, then waiting
            for ($i = 0; $i < 11; $i++) {
                $at = $base->addMinutes(15 * $i);
                $time = $at->format('H:i');
                if ($at->toDateString() !== $day->toDateString()) {
                    break;
                }
                $patient = ($di === 0 && $i === 8) ? $demoPatient : $patients[array_rand($patients)];
                $state = $i < 4 ? 'done' : ($i === 4 ? 'serving' : ($i < 9 ? 'waiting' : 'booked'));
                $status = match ($state) {
                    'done' => AppointmentStatus::Done, 'serving' => AppointmentStatus::InProgress,
                    'waiting' => AppointmentStatus::CheckedIn, default => AppointmentStatus::Booked,
                };
                $a = $this->appointment($doctor, $patient, $day, $time, $status, $now->subDays(2), $patient === $demoPatient ? AppointmentSource::App : null);
                if ($state === 'booked') {
                    continue;
                }
                $checkedIn = $at->subMinutes(mt_rand(2, 12))->min($now->subMinute());
                $ticket = [
                    'clinic_id' => $doctor->clinic_id, 'doctor_id' => $doctor->id, 'date' => $day->toDateString(), 'number' => ++$number,
                    'appointment_id' => $a->id, 'patient_id' => $patient->id, 'kind' => TicketKind::Appointment,
                    'checked_in_at' => $checkedIn->utc(),
                ];
                if ($state === 'done') {
                    $called = $at->min($now->subMinutes(30));
                    $ticket += ['status' => TicketStatus::Done, 'called_at' => $called->utc(), 'served_at' => $called->addMinute()->utc(), 'done_at' => $called->addMinutes(mt_rand(9, 15))->utc()];
                } elseif ($state === 'serving') {
                    $ticket += ['status' => TicketStatus::Serving, 'called_at' => $now->subMinutes(6)->utc(), 'served_at' => $now->subMinutes(5)->utc()];
                } else {
                    $ticket += ['status' => TicketStatus::Waiting];
                }
                QueueTicket::query()->create($ticket);
                if ($i === 6 || $i === 7) {
                    QueueTicket::query()->create([
                        'clinic_id' => $doctor->clinic_id, 'doctor_id' => $doctor->id, 'date' => $day->toDateString(), 'number' => ++$number,
                        'patient_id' => $patients[array_rand($patients)]->id, 'kind' => TicketKind::WalkIn, 'status' => TicketStatus::Waiting,
                        'checked_in_at' => $now->subMinutes(mt_rand(3, 25))->utc(),
                    ]);
                }
            }
        }
    }

    /** Bookings over the coming week (~40% of slots). @param list<Doctor> $doctors @param list<Patient> $patients */
    private function upcoming(array $doctors, array $patients, CarbonImmutable $today): void
    {
        for ($d = 1; $d <= 7; $d++) {
            $day = $today->addDays($d);
            foreach ($doctors as $doctor) {
                if (ScheduleException::query()->where('doctor_id', $doctor->id)->where('date', $day->toDateString())->exists()) {
                    continue;
                }
                foreach ($this->daySlots($doctor, $day) as $slot) {
                    if (mt_rand(1, 100) <= 40) {
                        $this->appointment($doctor, $patients[array_rand($patients)], $day, $slot['time'], AppointmentStatus::Booked, Clock::now()->subHours(mt_rand(1, 72)));
                    }
                }
            }
        }
    }
}
