<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Notify me when available": by medicine or by active ingredient, within a district or a radius. One notification, then closed. */
class AvailabilityAlert extends Model
{
    protected $fillable = ['user_id', 'medicine_id', 'active_ingredient_id', 'district', 'lat', 'lng', 'radius_km', 'notified_pharmacy_id', 'notified_at'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'radius_km' => 'integer', 'notified_at' => 'datetime'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('notified_at');
    }

    public function isActive(): bool
    {
        return $this->notified_at === null;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }

    /** @return BelongsTo<ActiveIngredient, $this> */
    public function activeIngredient(): BelongsTo
    {
        return $this->belongsTo(ActiveIngredient::class)->withTrashed();
    }

    /** @return BelongsTo<Pharmacy, $this> */
    public function notifiedPharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'notified_pharmacy_id')->withTrashed();
    }
}
