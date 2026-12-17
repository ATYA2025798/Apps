<?php

namespace App\Models;

use App\Enums\SessionStatus;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One class meeting of a group (spec: `sessions`). Named GroupSession to avoid clashing with HTTP sessions. */
class GroupSession extends Model
{
    protected $fillable = ['group_id', 'number', 'date', 'start_time', 'end_time', 'topic', 'status', 'opened_at', 'closed_at', 'opened_by'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'status' => SessionStatus::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'number' => 'integer',
        ];
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class)->withTrashed();
    }

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Session start as a UTC instant. */
    public function startsAt(): CarbonImmutable
    {
        return Clock::at($this->date->toDateString(), substr((string) $this->start_time, 0, 5));
    }

    public function endsAt(): CarbonImmutable
    {
        return Clock::at($this->date->toDateString(), substr((string) $this->end_time, 0, 5));
    }

    public function isOpen(): bool
    {
        return $this->status === SessionStatus::Open;
    }

    public function presentCount(): int
    {
        return $this->attendances()->whereIn('status', ['present', 'late'])->count();
    }
}
