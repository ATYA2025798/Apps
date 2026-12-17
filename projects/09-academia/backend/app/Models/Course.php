<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\Currency;
use App\Models\Concerns\Auditable;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'description', 'category', 'duration_hours', 'price_minor', 'currency',
        'image_path', 'status', 'min_attendance_pct', 'min_grade_pct',
    ];

    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'currency' => Currency::class,
            'price_minor' => 'integer',
            'duration_hours' => 'integer',
            'min_attendance_pct' => 'integer',
            'min_grade_pct' => 'integer',
        ];
    }

    /** @return HasMany<Group, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /** @param Builder<Course> $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', CourseStatus::Published->value);
    }

    public function formattedPrice(): string
    {
        return $this->currency->format($this->price_minor);
    }
}
