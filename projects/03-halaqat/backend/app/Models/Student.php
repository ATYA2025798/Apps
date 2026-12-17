<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\Gender;
use App\Enums\StudentLevel;
use App\Models\Concerns\Auditable;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'birth_date', 'gender', 'circle_id', 'parent_id', 'level', 'prior_pages', 'joined_on', 'is_active', 'notes'];

    protected function casts(): array
    {
        return [
            'birth_date' => DateOnly::class,
            'joined_on' => DateOnly::class,
            'gender' => Gender::class,
            'level' => StudentLevel::class,
            'prior_pages' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Circle, $this> */
    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    /** @return HasOne<Plan, $this> */
    public function plan(): HasOne
    {
        return $this->hasOne(Plan::class);
    }

    /** @return HasMany<Recitation, $this> */
    public function recitations(): HasMany
    {
        return $this->hasMany(Recitation::class);
    }

    /** @return HasMany<PageProgress, $this> */
    public function pageProgress(): HasMany
    {
        return $this->hasMany(PageProgress::class);
    }

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** @return HasMany<Exam, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /** Students the given user may see (dashboard + API). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isCenterStaff() => $query->whereHas('circle', fn (Builder $q) => $q->where('center_id', $user->center_id)),
            $user->isTeacher() => $query->whereHas('circle', fn (Builder $q) => $q->where('teacher_id', $user->id)),
            $user->isParent() => $query->where('parent_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }
}
