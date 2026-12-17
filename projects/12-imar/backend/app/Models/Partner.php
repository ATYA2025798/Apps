<?php

namespace App\Models;

use App\Enums\PartnerType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'type', 'contact_name', 'contact_phone', 'email'];

    protected function casts(): array
    {
        return ['type' => PartnerType::class];
    }

    /** @return HasMany<CaseFile, $this> */
    public function cases(): HasMany
    {
        return $this->hasMany(CaseFile::class);
    }

    /** @return HasMany<Allocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(Allocation::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin(), $user->isReviewer() => $query,
            $user->isPartner() => $query->whereKey($user->partner_id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
