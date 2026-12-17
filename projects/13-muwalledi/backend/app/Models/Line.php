<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A distribution line / panel fed by one power source, walked by one collector. */
class Line extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'power_source_id', 'area', 'collector_id', 'route_order'];

    /** @return BelongsTo<PowerSource, $this> */
    public function powerSource(): BelongsTo
    {
        return $this->belongsTo(PowerSource::class);
    }

    /** @return BelongsTo<User, $this> */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    /** @return HasMany<Subscriber, $this> */
    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class);
    }

    public function scopeForCollector(Builder $q, User $user): Builder
    {
        return $q->where('collector_id', $user->id);
    }
}
