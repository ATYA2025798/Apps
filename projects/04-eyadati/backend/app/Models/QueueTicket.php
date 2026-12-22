<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueTicket extends Model
{
    use Auditable, BelongsToClinic, HasFactory;

    protected $fillable = [
        'clinic_id', 'doctor_id', 'date', 'number', 'appointment_id', 'patient_id', 'visitor_name', 'kind', 'status',
        'checked_in_at', 'called_at', 'served_at', 'done_at', 'skipped_at', 'promoted_at', 'recalls', 'approaching_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'number' => 'integer',
            'kind' => TicketKind::class,
            'status' => TicketStatus::class,
            'checked_in_at' => 'immutable_datetime',
            'called_at' => 'immutable_datetime',
            'served_at' => 'immutable_datetime',
            'done_at' => 'immutable_datetime',
            'skipped_at' => 'immutable_datetime',
            'promoted_at' => 'immutable_datetime',
            'approaching_notified_at' => 'immutable_datetime',
            'recalls' => 'integer',
        ];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** Who comes in with this number; null for an anonymous walk-in. */
    public function personName(): ?string
    {
        return $this->visitor_name ?? $this->appointment?->personName() ?? $this->patient?->name;
    }

    public function scopeForDay(Builder $query, int $doctorId, string $date): Builder
    {
        return $query->where('doctor_id', $doctorId)->where('date', $date);
    }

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
