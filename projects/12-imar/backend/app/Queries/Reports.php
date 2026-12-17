<?php

namespace App\Queries;

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Models\Area;
use App\Models\Assessment;
use App\Models\CaseFile;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Spec §5 "Reports": by area and by partner, plus the de-identified CSV rows. */
final class Reports
{
    public function __construct(private User $user) {}

    /** @return Collection<int, array<string, mixed>> */
    public function byArea(): Collection
    {
        $cases = CaseFile::query()->visibleTo($this->user)
            ->join('housing_units', 'housing_units.id', '=', 'cases.housing_unit_id')
            ->join('buildings', 'buildings.id', '=', 'housing_units.building_id')
            ->selectRaw('buildings.area_id as area_id, count(*) as cases_n, sum(cases.estimated_cost) as est, sum(cases.funded_amount) as funded,'
                .' sum(case when cases.stage in (?, ?) then 1 else 0 end) as delivered, sum(housing_units.household_size) as people',
                [CaseStage::HandedOver->value, CaseStage::Closed->value])
            ->groupBy('buildings.area_id')->get()->keyBy('area_id');
        $damage = Assessment::query()->visibleTo($this->user)
            ->whereIn('assessments.id', Assessment::query()->selectRaw('max(id)')->groupBy('housing_unit_id'))
            ->where('assessments.status', '!=', AssessmentStatus::Rejected->value)
            ->join('housing_units', 'housing_units.id', '=', 'assessments.housing_unit_id')
            ->join('buildings', 'buildings.id', '=', 'housing_units.building_id')
            ->selectRaw('buildings.area_id as area_id, assessments.damage_level as level, count(*) as n')
            ->groupBy('buildings.area_id', 'assessments.damage_level')->get()->groupBy('area_id');

        return Area::query()->visibleTo($this->user)->orderBy('code')->get()->map(function (Area $a) use ($cases, $damage) {
            $c = $cases->get($a->id);
            $d = ($damage->get($a->id) ?? collect())->pluck('n', 'level');

            return [
                'area' => $a->label(), 'code' => $a->code,
                'total' => (int) ($d['total'] ?? 0), 'severe' => (int) ($d['severe'] ?? 0), 'partial' => (int) ($d['partial'] ?? 0),
                'minor' => (int) ($d['minor'] ?? 0), 'none' => (int) ($d['none'] ?? 0),
                'cases' => (int) ($c->cases_n ?? 0), 'people' => (int) ($c->people ?? 0), 'delivered' => (int) ($c->delivered ?? 0),
                'estimated' => (int) ($c->est ?? 0), 'funded' => (int) ($c->funded ?? 0),
            ];
        });
    }

    /** @return Collection<int, array<string, mixed>> */
    public function byPartner(): Collection
    {
        return Partner::query()->visibleTo($this->user)->orderBy('name')
            ->withCount(['cases', 'cases as delivered_count' => fn ($q) => $q->whereIn('stage', [CaseStage::HandedOver->value, CaseStage::Closed->value]),
                'cases as in_progress_count' => fn ($q) => $q->where('stage', CaseStage::InProgress->value)])
            ->withSum('allocations', 'amount')->withSum('cases', 'estimated_cost')
            ->get()->map(fn (Partner $p) => [
                'partner' => $p->name, 'type' => $p->type->label(), 'cases' => $p->cases_count, 'in_progress' => $p->in_progress_count,
                'delivered' => $p->delivered_count, 'allocated' => (int) $p->allocations_sum_amount, 'estimated' => (int) $p->cases_sum_estimated_cost,
            ]);
    }

    /** Case rows for the CSV export. Never contains owner ID numbers or phone numbers (spec §3). */
    public function exportQuery(?int $areaId = null, ?int $partnerId = null, ?string $stage = null): Builder
    {
        return CaseFile::query()->visibleTo($this->user)
            ->with(['unit.building.area', 'unit.latestAssessment', 'partner'])
            ->when($areaId, fn ($q) => $q->whereHas('unit.building', fn ($b) => $b->where('area_id', $areaId)))
            ->when($partnerId, fn ($q) => $q->where('partner_id', $partnerId))
            ->when($stage, fn ($q) => $q->where('stage', $stage))
            ->orderBy('id');
    }

    /** @return list<string> */
    public static function exportHeader(): array
    {
        return ['file_number', 'governorate', 'area', 'building_code', 'lat', 'lng', 'floor', 'unit_number', 'owner_name', 'household_size',
            'vulnerabilities', 'damage_level', 'habitable', 'occupied', 'stage', 'estimated_cost', 'funded_amount', 'currency', 'partner'];
    }

    /** @return list<string|int|float|null> */
    public static function exportRow(CaseFile $c): array
    {
        $u = $c->unit;
        $a = $u?->latestAssessment;

        return [
            $c->file_number, $u?->building?->area?->governorate, $u?->building?->area?->name, $u?->building?->code,
            $u?->building?->lat, $u?->building?->lng, $u?->floor, $u?->unit_number, $u?->owner_name, $u?->household_size,
            implode('|', $u?->vulnerabilities ?? []), $a?->damage_level?->value, $a ? (int) $a->habitable : null, $a ? (int) $a->occupied : null,
            $c->stage->value, round($c->estimated_cost / 100, 2), round($c->funded_amount / 100, 2), $c->currency, $c->partner?->name,
        ];
    }
}
