<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\SessionStatus;
use App\Models\Concerns\Auditable;
use App\Notifications\StudentPush;
use App\Push\FcmClient;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A running instance of a course: trainer + room + weekly schedule (days + time).
 * Sessions are generated from the schedule (App\Actions\Groups\GenerateSessions).
 */
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'course_id', 'trainer_id', 'room_id', 'start_date', 'end_date', 'days',
        'start_time', 'end_time', 'capacity', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'days' => 'array',
            'capacity' => 'integer',
            'status' => GroupStatus::class,
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    /** @return BelongsTo<Trainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class)->withTrashed();
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /** @return HasMany<GroupSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(GroupSession::class)->orderBy('date')->orderBy('start_time');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<Assessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /** Enrollments that may attend (active or completed). */
    public function attendingEnrollments(): HasMany
    {
        return $this->enrollments()->whereIn('status', array_map(fn ($s) => $s->value, EnrollmentStatus::attending()));
    }

    /** Rings everyone who attends this group and has the app on their phone. */
    public function ringStudents(StudentPush $push): void
    {
        if (FcmClient::enabled()) {
            User::query()->attendingGroup($this->id)->has('pushDevices')->get()->each(fn (User $user) => $user->notify($push));
        }
    }

    public function seatsTaken(): int
    {
        return $this->enrollments()->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Pending->value, EnrollmentStatus::Completed->value])->count();
    }

    public function heldSessionsCount(): int
    {
        return $this->sessions()->where('status', SessionStatus::Closed->value)->count();
    }

    /**
     * Other groups that need the same hall or the same trainer at the same hours.
     *
     * @return Collection<int, Group>
     */
    public function clashes(): Collection
    {
        return static::query()->whereKeyNot($this->id)->where('status', '!=', GroupStatus::Finished->value)
            ->whereDate('start_date', '<=', $this->end_date)->whereDate('end_date', '>=', $this->start_date)
            ->where(fn (Builder $q) => $q->where('trainer_id', $this->trainer_id)->when($this->room_id, fn (Builder $r) => $r->orWhere('room_id', $this->room_id)))
            ->get()
            ->filter(fn (Group $g) => array_intersect($g->days ?? [], $this->days ?? []) !== []
                && substr((string) $g->start_time, 0, 5) < substr((string) $this->end_time, 0, 5)
                && substr((string) $g->end_time, 0, 5) > substr((string) $this->start_time, 0, 5))
            ->values();
    }

    public function label(): string
    {
        return trim(($this->course->title ?? '').'، '.$this->code, '، ');
    }

    /** Groups taught by the given user's trainer profile. @param Builder<Group> $query */
    public function scopeTaughtBy(Builder $query, User $user): Builder
    {
        return $query->where('trainer_id', $user->trainer?->id ?? 0);
    }
}
