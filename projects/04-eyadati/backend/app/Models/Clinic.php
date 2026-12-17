<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Clinic extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'address', 'phone', 'working_hours', 'avg_visit_minutes', 'walk_in_every',
        'late_grace_minutes', 'no_show_minutes', 'booking_days_ahead', 'display_key',
    ];

    protected $hidden = ['display_key'];

    protected function casts(): array
    {
        return [
            'avg_visit_minutes' => 'integer', 'walk_in_every' => 'integer', 'late_grace_minutes' => 'integer',
            'no_show_minutes' => 'integer', 'booking_days_ahead' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Clinic $clinic) {
            $clinic->slug ??= Str::slug(Str::random(8));
            $clinic->display_key ??= Str::random(32);
        });
    }

    /** @return HasMany<Doctor, $this> */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /** @return HasMany<Patient, $this> */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function displayUrl(): string
    {
        return url('/display/'.$this->slug.'?key='.$this->display_key);
    }

    public function bookingUrl(): string
    {
        return url('/book/'.$this->slug);
    }
}
