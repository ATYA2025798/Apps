<?php

namespace App\Models;

use App\Enums\HouseholdStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\HouseholdFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Household extends Model
{
    /** @use HasFactory<HouseholdFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['card_number', 'head_name', 'phone', 'members_count', 'default_point_id', 'qr_token', 'status', 'special_needs'];

    protected function casts(): array
    {
        return ['status' => HouseholdStatus::class, 'members_count' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Household $h) {
            $h->qr_token ??= self::newQrToken();
            $h->status ??= HouseholdStatus::Active;
        });
    }

    /** Random, non-guessable token printed in the QR code. It carries no personal data. */
    public static function newQrToken(): string
    {
        return 'TK-'.Str::upper(Str::random(24));
    }

    /** @return BelongsTo<DistributionPoint, $this> */
    public function defaultPoint(): BelongsTo
    {
        return $this->belongsTo(DistributionPoint::class, 'default_point_id');
    }

    /** @return HasMany<MealClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(MealClaim::class);
    }

    /** @param Builder<Household> $q */
    public function scopeActive(Builder $q): void
    {
        $q->where('status', HouseholdStatus::Active);
    }
}
