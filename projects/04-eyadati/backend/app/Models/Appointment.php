<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToClinic;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use Auditable, BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'doctor_id', 'patient_id', 'date', 'time', 'source', 'status', 'slot_key', 'client_uuid',
        'code', 'created_by', 'cancelled_at', 'cancel_reason', 'reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'source' => AppointmentSource::class,
            'status' => AppointmentStatus::class,
            'cancelled_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public static function slotKey(int $doctorId, string $date, string $time): string
    {
        return $doctorId.':'.$date.':'.$time;
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** @return HasOne<QueueTicket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(QueueTicket::class);
    }

    /** Appointment start as an absolute instant (UTC), from the local date + time. */
    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date->format('Y-m-d').' '.$this->time, 'Asia/Gaza')->utc();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', AppointmentStatus::active());
    }

    /** Doctors (role doctor) only see their own appointments; staff see their clinic; patients their own. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isDoctor() => $query->where('doctor_id', $user->doctor?->id ?? 0),
            $user->isStaff() => $query->where('clinic_id', $user->clinic_id),
            $user->isPatient() => $query->whereIn('patient_id', Patient::query()->where('user_id', $user->id)->select('id')),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
