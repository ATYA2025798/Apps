<?php

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Models\Appeal;
use App\Models\Assessment;
use App\Models\BoqItem;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Models\User;
use Database\Seeders\ImarDemoSeeder;

it('seeds consistent, fictional demo data through the domain actions (small scale)', function () {
    putenv('IMAR_SEED_SCALE=0.05');
    try {
        $this->seed(ImarDemoSeeder::class);
    } finally {
        putenv('IMAR_SEED_SCALE');
    }

    expect(BoqItem::query()->count())->toBe(60)
        ->and(User::query()->where('phone', '0590000001')->first()->isAdmin())->toBeTrue()
        ->and(CaseFile::withTrashed()->count())->toBe(Assessment::query()->distinct('housing_unit_id')->count('housing_unit_id')) // one case per unit (merged ones archived)
        ->and(DuplicateFlag::query()->count())->toBeGreaterThan(0)
        ->and(Appeal::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(Assessment::query()->where('status', AssessmentStatus::Submitted->value)->count())->toBeGreaterThan(0);

    // every case's estimate equals its latest assessment's item sum
    CaseFile::query()->with('unit.latestAssessment.items')->get()->each(function (CaseFile $c) {
        expect($c->estimated_cost)->toBe($c->unit->latestAssessment->items->sum('total'));
    });
    // every non-surveyed case has a complete, ordered timeline
    CaseFile::query()->with('events')->where('stage', '!=', CaseStage::Surveyed->value)->get()->each(function (CaseFile $c) {
        expect($c->events->last()->to_stage)->toBe($c->stage)->and($c->events)->toHaveCount($c->stage->position() + 1);
    });
    // fictional IDs only ("00…")
    expect(HousingUnit::withTrashed()->get()->every(fn ($u) => str_starts_with($u->owner_national_id, '00')))->toBeTrue();
});
