<?php

namespace App\Queries;

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Models\Area;
use App\Models\HousingUnit;
use App\Models\User;
use Illuminate\Database\Query\JoinClause;

/**
 * Every area the viewer may see, building by building and home by home, for the model on the dashboard.
 * A building is a string with one letter per home from the ground up: w (on paper), b (being built), d (handed over);
 * a capital letter is a home that is not safe although a family lives in it (same rule as Stats::unsafeOccupied).
 */
class AreaModel
{
    /** More buildings than this do not fit on a plot; the counts always cover all of them. */
    public const int PER_PLOT = 48;

    /** @return list<array{id:int, name:string, governorate:string, homes:int, done:int, lit:int, people:int, buildings:list<string>}> */
    public function for(User $viewer): array
    {
        $homes = HousingUnit::query()->visibleTo($viewer)
            ->join('buildings', 'buildings.id', '=', 'housing_units.building_id')
            ->leftJoin('cases', 'cases.housing_unit_id', '=', 'housing_units.id')
            ->leftJoin('assessments as latest', fn (JoinClause $j) => $j->on('latest.housing_unit_id', '=', 'housing_units.id')
                ->whereRaw('latest.id = (select max(a.id) from assessments a where a.housing_unit_id = housing_units.id)'))
            ->orderBy('housing_units.floor')->orderBy('housing_units.id')->toBase()
            ->get(['buildings.area_id', 'housing_units.building_id', 'housing_units.household_size', 'cases.stage', 'latest.habitable', 'latest.occupied', 'latest.status'])
            ->groupBy('area_id');

        return Area::query()->visibleTo($viewer)->orderBy('code')->get()->map(function (Area $area) use ($homes) {
            $mine = $homes->get($area->id, collect());
            $lit = fn ($h) => $h->status !== null && $h->status !== AssessmentStatus::Rejected->value && ! $h->habitable && $h->occupied;
            $letter = function ($h) use ($lit) {
                $stuff = CaseStage::tryFrom((string) $h->stage)?->stuff() ?? 'waiting';

                return $lit($h) ? strtoupper($stuff[0]) : $stuff[0];
            };
            $buildings = $mine->groupBy('building_id')->map(fn ($b) => $b->map($letter)->implode(''))->values();

            return [
                'id' => $area->id,
                'name' => $area->name,
                'governorate' => $area->governorate,
                'homes' => $mine->count(),
                'done' => $mine->filter(fn ($h) => CaseStage::tryFrom((string) $h->stage)?->stuff() === 'done')->count(),
                'lit' => $mine->filter($lit)->count(),
                'people' => (int) $mine->filter($lit)->sum('household_size'),
                'buildings' => $buildings->sortByDesc(fn (string $b) => preg_match('/[A-Z]/', $b))->take(self::PER_PLOT)->values()->all(),
            ];
        })->all();
    }
}
