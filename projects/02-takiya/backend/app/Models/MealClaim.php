<?php

namespace App\Models;

use App\Enums\ConflictStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealClaim extends Model
{
    use Auditable;

    protected $fillable = [
        'client_uuid', 'household_id', 'batch_id', 'point_id', 'distributor_id', 'portions', 'claimed_at', 'device_id',
        'synced_at', 'dedupe_key', 'conflict_flag', 'conflict_of_id', 'conflict_status', 'reviewed_by', 'reviewed_at', 'review_note', 'is_late',
    ];

    protected function casts(): array
    {
        return [
            'portions' => 'integer',
            'claimed_at' => 'datetime',
            'synced_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'conflict_flag' => 'boolean',
            'conflict_status' => ConflictStatus::class,
            'is_late' => 'boolean',
        ];
    }

    /**
     * Claims that count as handed-out food: everything except voided conflicts.
     *
     * @param  Builder<MealClaim>  $q
     */
    public function scopeCounted(Builder $q): void
    {
        $q->where(fn ($q) => $q->whereNull('conflict_status')->orWhere('conflict_status', '!=', ConflictStatus::Voided->value));
    }

    public static function dedupeKey(int $batchId, int $householdId): string
    {
        return $batchId.':'.$householdId;
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class)->withTrashed();
    }

    /** @return BelongsTo<CookingBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CookingBatch::class, 'batch_id')->withTrashed();
    }

    /** @return BelongsTo<DistributionPoint, $this> */
    public function point(): BelongsTo
    {
        return $this->belongsTo(DistributionPoint::class, 'point_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    /** @return BelongsTo<MealClaim, $this> */
    public function conflictOf(): BelongsTo
    {
        return $this->belongsTo(MealClaim::class, 'conflict_of_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
