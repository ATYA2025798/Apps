<?php

namespace App\Models\Concerns;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Records owned by one clinic: staff only ever see their own clinic's rows. */
trait BelongsToClinic
{
    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->clinic_id === null || ! ($user->isStaff() || $user->isDoctor())) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($this->qualifyColumn('clinic_id'), $user->clinic_id);
    }
}
