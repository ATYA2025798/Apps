<?php

use App\Actions\Assessments\CalculateCost;
use App\Enums\DamageLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\BoqItem;

beforeEach(fn () => $this->w = imar());

it('estimates the cost as the sum of quantity × unit price over the BOQ lines', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']));

    // 10 m² walls × $28 + 2.5 m² windows × $90 = $280 + $225
    expect($a->estimated_cost)->toBe(50500)
        ->and($a->items()->sum('total'))->toBe(50500)
        ->and($a->items)->toHaveCount(2)
        ->and($a->unit->case->estimated_cost)->toBe(50500);
});

it('uses the rebuild template (area × rebuild price) for total damage and ignores itemised lines', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']), ['damage_level' => 'total'], ['area_m2' => 120]);

    expect($a->items)->toHaveCount(1)
        ->and($a->items->first()->boqItem->code)->toBe('RB-01')
        ->and((float) $a->items->first()->quantity)->toBe(120.0)
        ->and($a->estimated_cost)->toBe(120 * 30000);
});

it('sums repeated items into one line and keeps the catalogue price as a snapshot', function () {
    $r = app(CalculateCost::class)->handle(DamageLevel::Partial, 90, [
        ['code' => 'MS-01', 'quantity' => 4], ['boq_item_id' => $this->w['walls']->id, 'quantity' => 1.5],
    ]);
    expect($r['lines'])->toHaveCount(1)->and($r['lines'][0]['quantity'])->toBe(5.5)->and($r['total'])->toBe(15400);

    $a = submitAssessment($this->w['engineer'], building($this->w['north']));
    $this->w['walls']->update(['unit_price' => 99999]);
    expect($a->fresh()->estimated_cost)->toBe(50500)->and($a->items()->where('boq_item_id', $this->w['walls']->id)->value('unit_price'))->toBe(2800);
});

it('rejects inactive or unknown catalogue items and zero quantities', function (array $lines) {
    BoqItem::query()->where('code', 'DW-03')->update(['is_active' => false]);
    app(CalculateCost::class)->handle(DamageLevel::Partial, 90, $lines);
})->with([
    'inactive' => [[['code' => 'DW-03', 'quantity' => 1]]],
    'unknown' => [[['code' => 'ZZ-99', 'quantity' => 1]]],
    'zero quantity' => [[['code' => 'MS-01', 'quantity' => 0]]],
])->throws(BusinessRuleException::class);

it('needs a unit area to price a rebuild', function () {
    app(CalculateCost::class)->handle(DamageLevel::Total, 0, []);
})->throws(BusinessRuleException::class);

it('no damage means zero cost', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']), ['damage_level' => 'none', 'items' => []]);
    expect($a->estimated_cost)->toBe(0)->and($a->items)->toHaveCount(0);
});
