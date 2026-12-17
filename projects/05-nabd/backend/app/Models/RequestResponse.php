<?php

namespace App\Models;

use App\Enums\ResponseStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RequestResponse extends Model
{
    use Auditable;

    protected $fillable = ['blood_request_id', 'donor_id', 'status'];

    protected function casts(): array
    {
        return [
            'status' => ResponseStatus::class,
            'accepted_at' => 'datetime',
            'arrived_at' => 'datetime',
            'donated_at' => 'datetime',
            'no_show_at' => 'datetime',
            'declined_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BloodRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    /** @return HasOne<Donation, $this> */
    public function donation(): HasOne
    {
        return $this->hasOne(Donation::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if ($user->isHospitalStaff()) {
            return $query->whereHas('request', fn (Builder $q) => $q->where('hospital_id', $user->hospital_id ?? 0));
        }

        return $query->whereHas('donor', fn (Builder $q) => $q->where('user_id', $user->id));
    }
}
