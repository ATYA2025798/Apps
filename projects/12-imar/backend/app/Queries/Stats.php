<?php

namespace App\Queries;

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Enums\DamageLevel;
use App\Models\Allocation;
use App\Models\Assessment;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Models\User;

/** Dashboard and report figures, always scoped to what the user may see. */
final class Stats
{
    public function __construct(private User $user) {}

    public static function for(User $user): self
    {
        return new self($user);
    }

    /** Latest assessment per unit, by damage level. @return array<string, int> */
    public function unitsByDamage(): array
    {
        $rows = Assessment::query()->visibleTo($this->user)
            ->whereIn('assessments.id', Assessment::query()->selectRaw('max(id)')->groupBy('housing_unit_id'))
            ->where('status', '!=', AssessmentStatus::Rejected->value)
            ->selectRaw('damage_level, count(*) as n')->groupBy('damage_level')->pluck('n', 'damage_level');

        return collect(DamageLevel::cases())->mapWithKeys(fn (DamageLevel $d) => [$d->value => (int) ($rows[$d->value] ?? 0)])->all();
    }

    /** @return array<string, int> */
    public function casesByStage(): array
    {
        $rows = CaseFile::query()->visibleTo($this->user)->selectRaw('stage, count(*) as n')->groupBy('stage')->pluck('n', 'stage');

        return collect(CaseStage::cases())->mapWithKeys(fn (CaseStage $s) => [$s->value => (int) ($rows[$s->value] ?? 0)])->all();
    }

    public function awaitingReview(): int
    {
        return Assessment::query()->visibleTo($this->user)->where('status', AssessmentStatus::Submitted->value)->count();
    }

    public function openFlags(): int
    {
        return $this->user->isAdmin() || $this->user->isReviewer() ? DuplicateFlag::query()->visibleTo($this->user)->open()->count() : 0;
    }

    public function estimatedTotal(): int
    {
        return (int) CaseFile::query()->visibleTo($this->user)->sum('estimated_cost');
    }

    public function fundedTotal(): int
    {
        return (int) Allocation::query()->visibleTo($this->user)->sum('amount');
    }

    /** Safety priority (research update 2026-12-17): unsafe to live in, yet people live there. */
    public function unsafeOccupied(): int
    {
        return HousingUnit::query()->visibleTo($this->user)
            ->whereHas('latestAssessment', fn ($a) => $a->where('habitable', false)->where('occupied', true)
                ->where('status', '!=', AssessmentStatus::Rejected->value))->count();
    }

    public function householdMembers(): int
    {
        return (int) HousingUnit::query()->visibleTo($this->user)->sum('household_size');
    }
}
