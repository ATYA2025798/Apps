<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends Model
{
    protected $fillable = ['gym_class_id', 'starts_at', 'ends_at', 'capacity', 'is_cancelled'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'capacity' => 'integer', 'is_cancelled' => 'boolean'];
    }

    /** Seats taken: booked + attended (+ no_show — the seat was held). */
    public function seatsTaken(): int
    {
        return $this->bookings()->where('status', '!=', BookingStatus::Cancelled->value)->count();
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->seatsTaken());
    }

    /** @return BelongsTo<GymClass, $this> */
    public function gymClass(): BelongsTo
    {
        return $this->belongsTo(GymClass::class)->withTrashed();
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
