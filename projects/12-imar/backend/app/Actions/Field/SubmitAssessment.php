<?php

namespace App\Actions\Field;

use App\Actions\Assessments\CalculateCost;
use App\Actions\Cases\OpenCase;
use App\Actions\Duplicates\DetectDuplicates;
use App\Enums\AssessmentStatus;
use App\Enums\DamageLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\Assessment;
use App\Models\Building;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Receive one assessment from the field app's outbox (spec §3–4):
 *  • idempotent by client_uuid — re-sending returns the stored assessment unchanged;
 *  • a *returned* assessment is updated in place when the app re-sends it with the current version;
 *  • the unit is created/updated with it (keyed by its own client_uuid, or building + floor + number);
 *  • cost = Σ BOQ lines (rebuild template for total damage); the unit's case is opened or its estimate updated;
 *  • duplicate detection runs and the open flags are returned to the app.
 */
final class SubmitAssessment
{
    public function __construct(
        private CalculateCost $cost,
        private DetectDuplicates $duplicates,
        private OpenCase $openCase,
    ) {}

    /** @return array{assessment: Assessment, status: 'created'|'updated'|'unchanged', flags: list<DuplicateFlag>} */
    public function handle(array $data, User $engineer): array
    {
        return DB::transaction(function () use ($data, $engineer) {
            $existing = Assessment::withTrashed()->lockForUpdate()->firstWhere('client_uuid', $data['client_uuid']);
            if ($existing) {
                if ($existing->engineer_id !== $engineer->id) {
                    throw new BusinessRuleException(__('imar.errors.uuid_taken'), 'client_uuid');
                }
                $resubmission = $existing->status === AssessmentStatus::Returned
                    && (int) ($data['version'] ?? 0) === $existing->version;
                if (! $resubmission) {
                    return ['assessment' => $existing, 'status' => 'unchanged', 'flags' => $this->openFlags($existing->unit)];
                }
            }

            $unit = $this->upsertUnit($data['unit'], $engineer, $existing);
            if (! $existing) {
                $other = $unit->assessments()->whereNotIn('status', [AssessmentStatus::Rejected->value])->first();
                if ($other) {
                    throw new BusinessRuleException(__('imar.errors.unit_already_assessed'), 'unit');
                }
            }

            $level = DamageLevel::from($data['damage_level']);
            $calc = $this->cost->handle($level, (float) $unit->area_m2, $data['items'] ?? []);
            $attrs = [
                'damage_level' => $level,
                'habitable' => (bool) ($data['habitable'] ?? false),
                'occupied' => (bool) ($data['occupied'] ?? false),
                'damage_items' => $data['damage_items'] ?? null,
                'notes' => $data['notes'] ?? null,
                'gps_lat' => $data['gps']['lat'] ?? null,
                'gps_lng' => $data['gps']['lng'] ?? null,
                'gps_accuracy' => $data['gps']['accuracy'] ?? null,
                'captured_at' => $this->capturedAt($data['captured_at'] ?? null),
                'status' => AssessmentStatus::Submitted,
                'submitted_at' => now(),
                'estimated_cost' => $calc['total'],
                'currency' => Money::currency(),
            ];
            if ($existing) {
                $existing->update($attrs);
                $assessment = $existing;
                $assessment->items()->delete();
                $status = 'updated';
            } else {
                $assessment = Assessment::query()->create($attrs + [
                    'client_uuid' => $data['client_uuid'], 'housing_unit_id' => $unit->id, 'engineer_id' => $engineer->id, 'version' => 1,
                ]);
                $status = 'created';
            }
            $assessment->items()->createMany($calc['lines']);

            $this->openCase->handle($unit, $calc['total'], $engineer);
            $flags = $this->duplicates->handle($unit);

            return ['assessment' => $assessment->refresh(), 'status' => $status, 'flags' => $flags];
        });
    }

    private function upsertUnit(array $u, User $engineer, ?Assessment $existing): HousingUnit
    {
        $building = isset($u['building_id'])
            ? Building::query()->find($u['building_id'])
            : Building::query()->firstWhere('client_uuid', $u['building_client_uuid'] ?? '');
        if (! $building) {
            throw new BusinessRuleException(__('imar.errors.building_unknown'), 'unit.building_id');
        }
        if (! $engineer->worksIn($building->area_id)) {
            throw new BusinessRuleException(__('imar.errors.area_not_assigned'), 'unit.building_id');
        }

        $this->refuseArchived($u, $building, $existing);

        $unit = $existing?->unit
            ?? (! empty($u['client_uuid']) ? HousingUnit::query()->firstWhere('client_uuid', $u['client_uuid']) : null)
            ?? HousingUnit::query()->where('building_id', $building->id)->where('floor', $u['floor'])->where('unit_number', $u['unit_number'])->first()
            ?? new HousingUnit(['client_uuid' => $u['client_uuid'] ?? null]);
        if ($unit->exists && $unit->building_id !== $building->id) {
            throw new BusinessRuleException(__('imar.errors.unit_building_mismatch'), 'unit.building_id');
        }

        $taken = HousingUnit::query()->where('building_id', $building->id)->where('floor', $u['floor'])->where('unit_number', $u['unit_number'])
            ->when($unit->exists, fn ($q) => $q->whereKeyNot($unit->id))->exists();
        if ($taken) {
            throw new BusinessRuleException(__('imar.errors.unit_number_taken'), 'unit.unit_number');
        }

        $fields = ['floor', 'unit_number', 'area_m2', 'rooms', 'owner_name', 'owner_phone', 'household_size', 'vulnerabilities'];
        $unit->fill(array_intersect_key($u, array_flip($fields)) + ['building_id' => $building->id]);
        if (array_key_exists('owner_national_id', $u)) {
            $unit->owner_national_id = $u['owner_national_id'];
        }
        $unit->save();

        return $unit;
    }

    /** The home was archived as a duplicate: say so for this item instead of failing on the unique keys. */
    private function refuseArchived(array $u, Building $building, ?Assessment $existing): void
    {
        $archived = HousingUnit::onlyTrashed()->where(fn ($q) => $q
            ->when($existing, fn ($w) => $w->orWhere('id', $existing->housing_unit_id))
            ->when($u['client_uuid'] ?? null, fn ($w, $uuid) => $w->orWhere('client_uuid', $uuid))
            ->orWhere(fn ($w) => $w->where('building_id', $building->id)->where('floor', $u['floor'])->where('unit_number', $u['unit_number'])));
        if ($archived->exists()) {
            throw new BusinessRuleException(__('imar.errors.unit_merged'), 'unit');
        }
    }

    /** A phone clock that runs ahead must not cost the engineer the visit: the future becomes now. */
    private function capturedAt(?string $at): CarbonInterface
    {
        $t = $at ? Date::parse($at)->utc() : now();

        return $t->isFuture() ? now() : $t;
    }

    /** @return list<DuplicateFlag> */
    private function openFlags(?HousingUnit $unit): array
    {
        return $unit ? $unit->openDuplicateFlags()->get()->all() : [];
    }
}
