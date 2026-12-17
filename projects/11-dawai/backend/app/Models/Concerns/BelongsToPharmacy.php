<?php

namespace App\Models\Concerns;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Records owned by one pharmacy: staff only ever see their own pharmacy's rows; the network admin sees all. */
trait BelongsToPharmacy
{
    protected static function bootBelongsToPharmacy(): void
    {
        static::creating(function ($model) {
            if ($model->getAttribute('pharmacy_id') === null && ($id = auth()->user()?->pharmacy_id)) {
                $model->setAttribute('pharmacy_id', $id);
            }
        });
    }

    /** @return BelongsTo<Pharmacy, $this> */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function scopeForPharmacy(Builder $query, User|Pharmacy|int|null $pharmacy): Builder
    {
        $id = match (true) {
            $pharmacy instanceof User => $pharmacy->pharmacy_id,
            $pharmacy instanceof Pharmacy => $pharmacy->id,
            default => $pharmacy,
        };

        return $id === null ? $query->whereRaw('1 = 0') : $query->where($this->qualifyColumn('pharmacy_id'), $id);
    }

    /** Admin: everything. Staff: own pharmacy. Anyone else: nothing. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $this->scopeForPharmacy($query, $user->isStaff() ? $user : null);
    }

    public function samePharmacyAs(User $user): bool
    {
        return $user->pharmacy_id !== null && (int) $this->pharmacy_id === (int) $user->pharmacy_id;
    }
}
