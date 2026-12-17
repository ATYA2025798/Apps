<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\TrainerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trainer extends Model
{
    /** @use HasFactory<TrainerFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'specialty', 'bio', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getNameAttribute(): string
    {
        return (string) $this->user?->name;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsToMany<Member, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class)->withTimestamps();
    }

    /** @return HasMany<GymClass, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(GymClass::class);
    }
}
