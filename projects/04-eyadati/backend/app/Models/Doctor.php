<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use Auditable, BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = ['clinic_id', 'user_id', 'name', 'specialty', 'fee', 'currency', 'room', 'is_active'];

    protected function casts(): array
    {
        return ['fee' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Schedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /** @return HasMany<ScheduleException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasMany<QueueTicket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(QueueTicket::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** "د. أحمد" — used in the spoken announcement. */
    public function displayName(): string
    {
        return str_starts_with($this->name, 'د.') ? $this->name : 'د. '.$this->name;
    }

    /** Fee formatted in major units: 50.00 ILS */
    public function feeLabel(): string
    {
        return number_format($this->fee / 100, 2).' '.$this->currency;
    }
}
