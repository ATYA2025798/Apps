<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\GymClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A recurring weekly group class ("classes" in the spec; GymClass because Class is reserved in PHP). */
class GymClass extends Model
{
    /** @use HasFactory<GymClassFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'trainer_id', 'section_id', 'weekday', 'start_time', 'duration_minutes', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'duration_minutes' => 'integer', 'capacity' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Trainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class)->withTrashed();
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return HasMany<ClassSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }
}
