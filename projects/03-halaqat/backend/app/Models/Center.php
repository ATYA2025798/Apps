<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CenterFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Center extends Model
{
    /** @use HasFactory<CenterFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'address', 'phone'];

    /** @return HasMany<Circle, $this> */
    public function circles(): HasMany
    {
        return $this->hasMany(Circle::class);
    }

    /** @return HasManyThrough<Student, Circle, $this> */
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Circle::class);
    }

    /** @return HasMany<User, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->whereKey($user->center_id ?? 0);
    }
}
