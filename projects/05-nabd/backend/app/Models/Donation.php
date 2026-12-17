<?php

namespace App\Models;

use App\Enums\Component;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A donation confirmed by a hospital (the only source of truth for eligibility besides the self-reported baseline). */
class Donation extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['donor_id', 'hospital_id', 'blood_request_id', 'request_response_id', 'donated_on', 'component'];

    protected function casts(): array
    {
        return [
            'component' => Component::class,
            'donated_on' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    /** @return BelongsTo<Hospital, $this> */
    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class)->withTrashed();
    }

    /** @return BelongsTo<BloodRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if ($user->isHospitalStaff()) {
            return $query->where('hospital_id', $user->hospital_id ?? 0);
        }

        return $query->whereHas('donor', fn (Builder $q) => $q->where('user_id', $user->id));
    }
}
