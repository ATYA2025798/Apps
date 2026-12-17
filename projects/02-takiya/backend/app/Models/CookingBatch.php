<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\CookingBatchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CookingBatch extends Model
{
    /** @use HasFactory<CookingBatchFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'date', 'dish', 'portions_cooked', 'total_cost_minor', 'currency', 'photos', 'status', 'notes',
        'portions_distributed', 'portions_remaining', 'cost_per_portion_minor', 'distribution_started_at', 'closed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => BatchStatus::class,
            'photos' => 'array',
            'portions_cooked' => 'integer',
            'total_cost_minor' => 'integer',
            'portions_distributed' => 'integer',
            'portions_remaining' => 'integer',
            'cost_per_portion_minor' => 'integer',
            'distribution_started_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return HasMany<BatchAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(BatchAllocation::class, 'batch_id');
    }

    /** @return HasMany<MealClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(MealClaim::class, 'batch_id');
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'batch_id');
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'batch_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Claims that count as handed-out food: everything except voided conflicts. */
    public function countedClaims(): HasMany
    {
        return $this->claims()->where(fn ($q) => $q->whereNull('conflict_status')->orWhere('conflict_status', '!=', ConflictStatus::Voided->value));
    }

    public function distributedPortions(?int $pointId = null): int
    {
        return (int) $this->countedClaims()->when($pointId, fn ($q) => $q->where('point_id', $pointId))->sum('portions');
    }

    /** @param Builder<CookingBatch> $q */
    public function scopeOpen(Builder $q): void
    {
        $q->where('status', BatchStatus::Distributing);
    }
}
