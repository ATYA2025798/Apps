<?php

namespace App\Models;

use App\Enums\CaseStage;
use App\Models\Concerns\Auditable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;

/**
 * The reconstruction file of one housing unit ("case"). The home owner signs in to it with
 * file number + access code and receives a Sanctum token whose tokenable is the case itself.
 */
class CaseFile extends Model implements Authenticatable
{
    use Auditable, AuthenticatableTrait, HasApiTokens, HasFactory, SoftDeletes;

    protected $table = 'cases';

    protected $fillable = ['housing_unit_id', 'file_number', 'stage', 'estimated_cost', 'funded_amount', 'currency', 'partner_id', 'owner_access_code', 'stage_changed_at'];

    protected $hidden = ['owner_access_code'];

    /** Owner sessions are token-only: the hashed access code plays the password role; no remember-me. */
    public function getAuthPasswordName(): string
    {
        return 'owner_access_code';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    protected function casts(): array
    {
        return [
            'stage' => CaseStage::class,
            'estimated_cost' => 'integer',
            'funded_amount' => 'integer',
            'owner_access_code' => 'hashed',
            'stage_changed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['stage', 'estimated_cost', 'funded_amount', 'partner_id'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** @return BelongsTo<HousingUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(HousingUnit::class, 'housing_unit_id')->withTrashed();
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** @return HasMany<CaseEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(CaseEvent::class, 'case_id')->orderBy('at')->orderBy('id');
    }

    /** @return HasMany<Allocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(Allocation::class, 'case_id');
    }

    /** @return HasMany<Appeal, $this> */
    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class, 'case_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->where('cases.partner_id', $user->partner_id),
            default => $query->whereHas('unit.building', fn ($b) => $b->whereIn('area_id', $user->areaIds())),
        };
    }
}
