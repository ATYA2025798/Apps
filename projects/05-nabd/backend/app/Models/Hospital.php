<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\HospitalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A hospital / blood bank. Only verified hospitals may create blood requests (spec §8). */
class Hospital extends Model
{
    /** @use HasFactory<HospitalFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'city', 'address', 'blood_bank_phone', 'lat', 'lng'];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'verified_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function verify(User $by): void
    {
        $this->forceFill(['verified_at' => now(), 'verified_by' => $by->id])->save();
    }

    public function unverify(): void
    {
        $this->forceFill(['verified_at' => null, 'verified_by' => null])->save();
    }

    /** @return HasMany<BloodRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(BloodRequest::class);
    }

    /** @return HasMany<User, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->whereNotNull('verified_at');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->whereKey($user->hospital_id ?? 0);
    }
}
