<?php

namespace App\Actions\Booking;

use App\Domain\Booking\SlotFinder;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Book a slot (app, public web page, or reception on the phone).
 * No double booking (acceptance criterion §8): the doctor row is locked for the check-then-insert,
 * and the unique `slot_key` index rejects any insert that still races past the check.
 * Idempotent by client_uuid: repeating the same request returns the same appointment.
 */
class BookAppointment
{
    public function __construct(private SlotFinder $slots, private ResolvePatient $patients) {}

    /**
     * @param  array{doctor_id: int, date: string, time: string, name?: ?string, phone: string, birth_year?: ?int, client_uuid?: ?string}  $data
     * @return array{appointment: Appointment, created: bool}
     */
    public function handle(array $data, AppointmentSource $source, ?User $by = null, ?User $patientUser = null): array
    {
        if (! empty($data['client_uuid']) && $existing = Appointment::query()->where('client_uuid', $data['client_uuid'])->first()) {
            if ($patientUser && $existing->patient?->user_id !== $patientUser->id) {
                throw new BusinessRuleException(__('eyadati.errors.uuid_conflict'), 'client_uuid');
            }

            return ['appointment' => $existing, 'created' => false];
        }

        try {
            $appointment = DB::transaction(function () use ($data, $source, $by, $patientUser) {
                $doctor = Doctor::query()->whereKey($data['doctor_id'])->lockForUpdate()->firstOrFail();
                if (! $this->slots->isAvailable($doctor, $data['date'], $data['time'])) {
                    throw new BusinessRuleException(__('eyadati.errors.slot_unavailable'), 'time');
                }
                $patient = $this->patients->handle($doctor->clinic, $data['name'] ?? '', $data['phone'], $data['birth_year'] ?? null, $patientUser);

                $sameDay = Appointment::query()->where('doctor_id', $doctor->id)->where('patient_id', $patient->id)
                    ->where('date', $data['date'])->active()->exists();
                if ($sameDay) {
                    throw new BusinessRuleException(__('eyadati.errors.already_booked_day'), 'date');
                }

                return Appointment::query()->create([
                    'clinic_id' => $doctor->clinic_id,
                    'doctor_id' => $doctor->id,
                    'patient_id' => $patient->id,
                    'date' => $data['date'],
                    'time' => $data['time'],
                    'source' => $source,
                    'status' => AppointmentStatus::Booked,
                    'slot_key' => Appointment::slotKey($doctor->id, $data['date'], $data['time']),
                    'client_uuid' => $data['client_uuid'] ?? null,
                    'code' => self::code(),
                    'created_by' => $by?->id,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            // Lost a race for the same slot (or the same client_uuid) between the check and the insert.
            if (! empty($data['client_uuid']) && $existing = Appointment::query()->where('client_uuid', $data['client_uuid'])->first()) {
                return ['appointment' => $existing, 'created' => false];
            }
            throw new BusinessRuleException(__('eyadati.errors.slot_taken'), 'time');
        }

        return ['appointment' => $appointment, 'created' => true];
    }

    /** Short public tracking code (no 0/O/1/I to avoid misreading). */
    public static function code(): string
    {
        return Str::upper(Str::of(Str::random(16))->replaceMatches('/[^A-HJ-NP-Za-hj-np-z2-9]/', '')->substr(0, 8)->padRight(8, 'X'));
    }
}
