<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Enums\CaseStage;
use App\Queries\AreaModel;
use App\Queries\Stats;

it('draws one letter per home: its material is the stage, a capital is a family in an unsafe home', function () {
    $w = imar();
    $house = building($w['north']);
    $ground = submitAssessment($w['engineer'], $house, ['habitable' => false, 'occupied' => true], ['floor' => 0, 'unit_number' => '1']);
    $upper = submitAssessment($w['engineer'], $house, ['habitable' => true, 'occupied' => true], ['floor' => 1, 'unit_number' => '2']);
    app(ReviewAssessment::class)->approve($upper, $w['reviewer']);
    $upper->unit->case()->update(['stage' => CaseStage::HandedOver]);

    $model = app(AreaModel::class);
    $north = collect($model->for($w['admin']))->firstWhere('id', $w['north']->id);
    expect($north['buildings'])->toBe(['Wd'])
        ->and([$north['homes'], $north['done'], $north['lit']])->toBe([2, 1, 1])
        ->and(array_sum(array_column($model->for($w['admin']), 'lit')))->toBe(Stats::for($w['admin'])->unsafeOccupied());

    // a rejected assessment proves nothing, and a reviewer sees only the assigned areas
    app(ReviewAssessment::class)->reject($ground, $w['reviewer'], 'مكررة');
    $mine = $model->for($w['reviewer']);
    expect(collect($mine)->firstWhere('id', $w['north']->id)['buildings'])->toBe(['wd'])
        ->and(collect($mine)->pluck('id'))->not->toContain($w['south']->id);
});
