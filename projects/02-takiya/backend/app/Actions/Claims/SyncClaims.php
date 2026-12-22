<?php

namespace App\Actions\Claims;

use App\Actions\Batches\AdvanceBatch;
use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Enums\HouseholdStatus;
use App\Models\CookingBatch;
use App\Models\Household;
use App\Models\MealClaim;
use App\Models\User;
use App\Support\PortionRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent batch upload of meal claims recorded (often offline) by a distributor.
 *
 * Per item result status:
 *  - created   : first claim of this household for this batch
 *  - exists    : same client_uuid already synced (re-send) → nothing changes
 *  - conflict  : another claim already exists for this household + batch (e.g. a second device);
 *                the claim is stored with conflict_flag for review, never deleted
 *  - rejected  : validation / business rule failure (error explains)
 */
class SyncClaims
{
    public function __construct(private AdvanceBatch $advance) {}

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array{client_uuid: string, status: string, id: int|null, portions: int|null, error: string|null, existing_claimed_at: string|null}>
     */
    public function handle(User $distributor, array $items): array
    {
        $rules = PortionRules::current();
        $pointIds = $distributor->points()->pluck('distribution_points.id')->all();
        $touchedClosed = [];
        $results = [];

        foreach ($items as $item) {
            $results[] = $this->one($distributor, $item, $rules, $pointIds, $touchedClosed);
        }

        // Late claims change the closing numbers of already-closed batches.
        foreach (array_unique($touchedClosed) as $batchId) {
            $batch = CookingBatch::query()->find($batchId);
            if ($batch) {
                $this->advance->snapshot($batch);
                $batch->save();
            }
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<int>  $pointIds
     * @param  list<int>  $touchedClosed
     */
    private function one(User $distributor, array $item, PortionRules $rules, array $pointIds, array &$touchedClosed): array
    {
        $uuid = (string) $item['client_uuid'];

        $existing = MealClaim::query()->where('client_uuid', $uuid)->first();
        if ($existing) {
            return $this->result($uuid, 'exists', $existing);
        }

        if (! in_array((int) $item['point_id'], $pointIds, true)) {
            return $this->rejected($uuid, __('takiya.errors.point_not_assigned'));
        }

        $household = isset($item['household_id'])
            ? Household::query()->withTrashed()->find($item['household_id'])
            : Household::query()->withTrashed()->where('qr_token', $item['qr_token'] ?? '')->first();
        // A phone clock that runs ahead must not lose the meal (nor the rest of the upload with it).
        $at = Carbon::parse($item['claimed_at'])->utc()->min(now());
        if (! $household || ($household->trashed() && $household->deleted_at->lt($at))) {
            return $this->rejected($uuid, __('takiya.errors.household_not_found'));
        }
        if ($household->status !== HouseholdStatus::Active && ! $this->wasUntil($household, 'status', HouseholdStatus::Active->value, $at)) {
            return $this->rejected($uuid, __('takiya.errors.household_suspended'));
        }

        $batch = CookingBatch::query()->find($item['batch_id']);
        if (! $batch || ! $batch->status->acceptsClaims()) {
            return $this->rejected($uuid, __('takiya.errors.batch_not_open'));
        }
        if (! $batch->allocations()->where('point_id', $item['point_id'])->exists()) {
            return $this->rejected($uuid, __('takiya.errors.point_not_allocated'));
        }
        // A distributor serves only the households registered at the point he is working at
        // (the phone only stores its point's cards); a card from another point is refused, not counted here.
        if ((int) $household->default_point_id !== (int) $item['point_id'] && ! $this->wasUntil($household, 'default_point_id', (int) $item['point_id'], $at)) {
            return $this->rejected($uuid, __('takiya.errors.household_other_point'));
        }

        $attrs = [
            'client_uuid' => $uuid,
            'household_id' => $household->id,
            'batch_id' => $batch->id,
            'point_id' => (int) $item['point_id'],
            'distributor_id' => $distributor->id,
            'portions' => $rules->portionsFor($household->members_count),
            'claimed_at' => $at,
            'device_id' => $item['device_id'] ?? null,
            'synced_at' => now(),
            'is_late' => $batch->status === BatchStatus::Closed,
        ];

        $claim = DB::transaction(function () use ($attrs, $batch, $household) {
            $first = MealClaim::query()->where('dedupe_key', MealClaim::dedupeKey($batch->id, $household->id))->lockForUpdate()->first();
            if ($first) {
                return MealClaim::query()->create($attrs + [
                    'conflict_flag' => true, 'conflict_of_id' => $first->id, 'conflict_status' => ConflictStatus::Pending,
                ]);
            }
            try {
                return MealClaim::query()->create($attrs + ['dedupe_key' => MealClaim::dedupeKey($batch->id, $household->id)]);
            } catch (UniqueConstraintViolationException) {
                // Lost a race with a concurrent request for the same household → it is a conflict.
                $first = MealClaim::query()->where('dedupe_key', MealClaim::dedupeKey($batch->id, $household->id))->firstOrFail();

                return MealClaim::query()->create($attrs + [
                    'conflict_flag' => true, 'conflict_of_id' => $first->id, 'conflict_status' => ConflictStatus::Pending,
                ]);
            }
        });

        if ($batch->status === BatchStatus::Closed) {
            $touchedClosed[] = $batch->id;
        }

        return $this->result($uuid, $claim->conflict_flag ? 'conflict' : 'created', $claim);
    }

    /**
     * The meal was handed over offline before the office changed the family (suspended, moved): it is out of the pot,
     * so it is counted. Only meals after the change are refused.
     */
    private function wasUntil(Household $household, string $field, int|string $value, Carbon $at): bool
    {
        return $household->activities()->where("properties->old->$field", $value)->where('created_at', '>=', $at)->exists();
    }

    private function result(string $uuid, string $status, MealClaim $claim): array
    {
        $original = $claim->conflict_flag ? $claim->conflictOf : null;

        return [
            'client_uuid' => $uuid,
            'status' => $status,
            'id' => $claim->id,
            'portions' => $claim->portions,
            'error' => null,
            'existing_claimed_at' => $original?->claimed_at?->toIso8601String(),
        ];
    }

    private function rejected(string $uuid, string $error): array
    {
        return ['client_uuid' => $uuid, 'status' => 'rejected', 'id' => null, 'portions' => null, 'error' => $error, 'existing_claimed_at' => null];
    }
}
