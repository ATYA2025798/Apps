<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\ScopedToCenter;
use Database\Factories\CircleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Circle extends Model
{
    /** @use HasFactory<CircleFactory> */
    use Auditable, HasFactory, ScopedToCenter, SoftDeletes;

    protected $fillable = ['center_id', 'teacher_id', 'name', 'starts_at', 'ends_at', 'days', 'gender', 'is_active'];

    protected function casts(): array
    {
        return ['days' => 'array', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Center, $this> */
    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** @return HasMany<Attendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    protected static function centerColumn(): string
    {
        return 'center_id';
    }

    /** Arabic phrase for messages: "حلقة أبي بكر" — names that already start with «حلقة» are not prefixed twice. */
    public static function phraseAr(?self $circle): string
    {
        $name = trim((string) $circle?->name);

        return $name === '' || str_starts_with($name, 'حلقة') ? $name : 'حلقة '.$name;
    }
}
