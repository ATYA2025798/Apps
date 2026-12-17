<?php

namespace App\Models;

use App\Domain\Eligibility\Eligibility;
use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\Gender;
use App\Enums\ResponseStatus;
use App\Models\Concerns\Auditable;
use Carbon\CarbonImmutable;
use Database\Factories\DonorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A blood donor. Health data is limited to the blood type and donation dates (spec §8).
 * lat/lng are approximate (rounded to ~1 km) and never shown to hospitals.
 */
class Donor extends Model
{
    /** @use HasFactory<DonorFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'name', 'phone', 'gender', 'birth_year', 'blood_type', 'city', 'lat', 'lng',
        'available', 'last_donation_at', 'last_donation_component', 'notify_radius_km',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'blood_type' => BloodType::class,
            'last_donation_component' => Component::class,
            'lat' => 'float',
            'lng' => 'float',
            'available' => 'boolean',
            'last_donation_at' => 'date',
            'birth_year' => 'integer',
            'notify_radius_km' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /** @return HasMany<Donation, $this> */
    public function confirmedDonations(): HasMany
    {
        return $this->hasMany(Donation::class)->whereNotNull('confirmed_at');
    }

    /** @return HasMany<RequestResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(RequestResponse::class);
    }

    public function nextEligibleAt(): ?CarbonImmutable
    {
        return Eligibility::nextEligibleAt($this);
    }

    /** Latest known donation day ("Y-m-d"): confirmed donations or the self-reported baseline. */
    public function lastDonatedOn(): ?string
    {
        $donations = $this->relationLoaded('confirmedDonations') ? $this->confirmedDonations : $this->confirmedDonations()->get();
        $dates = $donations->map(fn (Donation $d) => $d->donated_on->toDateString());
        if ($this->last_donation_at) {
            $dates->push($this->last_donation_at->toDateString());
        }

        return $dates->max();
    }

    public function isEligible(): bool
    {
        return Eligibility::isEligible($this);
    }

    public function hasLocation(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    /** Admin: all donors. Hospital staff: donors who answered one of their hospital's requests. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if ($user->isHospitalStaff()) {
            return $query->whereHas('responses', fn (Builder $r) => $r
                ->where('status', '!=', ResponseStatus::Declined->value)
                ->whereHas('request', fn (Builder $q) => $q->where('hospital_id', $user->hospital_id ?? 0)));
        }

        return $query->where('user_id', $user->id);
    }
}
