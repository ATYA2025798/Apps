<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Enums\CaseStage;

beforeEach(function () {
    $this->w = imar();
    $b = building($this->w['north']);
    $this->a = submitAssessment($this->w['engineer'], $b);
    $this->b = submitAssessment($this->w['engineer'], building($this->w['north'], ['lat' => 31.53, 'lng' => 34.45]));
    app(ReviewAssessment::class)->approve($this->b, $this->w['reviewer']);
    $this->case = $this->b->unit->case->fresh();
    app(AdvanceCase::class)->handle($this->case, CaseStage::Approved, $this->w['reviewer']);
    app(AllocateFunds::class)->handle($this->case->fresh(), $this->w['partner'], 50000, $this->w['admin']);
});

it('renders every dashboard page for an admin', function (string $url) {
    $this->actingAs($this->w['admin'])->get($url)->assertOk();
})->with([
    '/admin', '/admin/areas', '/admin/buildings', '/admin/housing-units', '/admin/assessments', '/admin/duplicate-flags',
    '/admin/cases', '/admin/cases-board', '/admin/appeals', '/admin/allocations', '/admin/boq-items', '/admin/partners',
    '/admin/users', '/admin/damage-map', '/admin/reports',
]);

it('renders the record pages', function () {
    $admin = $this->w['admin'];
    $this->actingAs($admin)->get('/admin/assessments/'.$this->a->id)->assertOk()->assertSee($this->a->unit->owner_name);
    $this->actingAs($admin)->get('/admin/cases/'.$this->case->id)->assertOk()->assertSee($this->case->file_number);
    $this->actingAs($admin)->get('/admin/housing-units/'.$this->a->housing_unit_id)->assertOk();
    $this->actingAs($admin)->get('/admin/buildings/'.$this->a->unit->building_id)->assertOk();
});
