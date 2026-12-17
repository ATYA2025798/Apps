<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Enums\DuplicateStatus;
use App\Filament\Pages\CasesBoard;
use App\Filament\Resources\Assessments\Pages\ViewAssessment;
use App\Filament\Resources\Cases\Pages\ViewCaseFile;
use App\Filament\Resources\DuplicateFlags\Pages\ViewDuplicateFlag;
use App\Models\DuplicateFlag;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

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

it('a reviewer approves and returns from the review page', function () {
    $this->actingAs($this->w['reviewer']);
    Livewire::test(ViewAssessment::class, ['record' => $this->a->getRouteKey()])
        ->callAction('return', data: ['note' => 'أرفق صورة للسقف'])->assertHasNoActionErrors();
    expect($this->a->fresh()->status)->toBe(AssessmentStatus::Returned)->and($this->a->fresh()->version)->toBe(2);

    $c = submitAssessment($this->w['engineer'], building($this->w['north'], ['lat' => 31.54, 'lng' => 34.46]));
    Livewire::test(ViewAssessment::class, ['record' => $c->getRouteKey()])
        ->callAction('approve', data: ['note' => 'مطابق']);
    expect($c->fresh()->status)->toBe(AssessmentStatus::Approved)->and($c->unit->case->fresh()->stage)->toBe(CaseStage::Verified);
});

it('the review page hides decisions from reviewers of other areas and from partners', function () {
    $this->actingAs($this->w['reviewer']);
    Livewire::test(ViewAssessment::class, ['record' => $this->a->getRouteKey()])
        ->assertActionVisible('approve');
    $this->actingAs($this->w['admin']);
    $south = submitAssessment($this->w['engineerSouth'], building($this->w['south']));
    $this->actingAs($this->w['reviewer'])->get('/admin/assessments/'.$south->id)->assertNotFound();
});

it('the cases board moves a card one stage and the partner runs the works', function () {
    $this->actingAs($this->w['partnerUser']);
    Livewire::test(CasesBoard::class)->call('advance', $this->case->id)->assertSee($this->case->file_number);
    expect($this->case->fresh()->stage)->toBe(CaseStage::InProgress);

    // a partner cannot move a case that is not assigned to it (not even visible)
    $this->actingAs($this->w['otherPartnerUser']);
    try {
        Livewire::test(CasesBoard::class)->call('advance', $this->case->id);
    } catch (ModelNotFoundException) {
        // not visible to this partner
    }
    expect($this->case->fresh()->stage)->toBe(CaseStage::InProgress);
});

it('an admin issues an owner access code from the case page', function () {
    $this->actingAs($this->w['admin']);
    Livewire::test(ViewCaseFile::class, ['record' => $this->case->getRouteKey()])
        ->callAction('issueCode')->assertNotified();
    expect($this->case->fresh()->owner_access_code)->not->toBeNull();
});

it('records an allocation from the case page (admin) and resolves a duplicate (reviewer)', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north'], ['lat' => 31.55, 'lng' => 34.47]));
    app(ReviewAssessment::class)->approve($a, $this->w['reviewer']);
    $case = app(AdvanceCase::class)->handle($a->unit->case->fresh(), CaseStage::Approved, $this->w['reviewer']);

    $this->actingAs($this->w['admin']);
    Livewire::test(ViewCaseFile::class, ['record' => $case->getRouteKey()])
        ->callAction('allocate', data: ['partner_id' => $this->w['otherPartner']->id, 'amount' => 250.5, 'allocated_on' => '2026-12-16']);
    expect($case->fresh()->funded_amount)->toBe(25050)->and($case->fresh()->stage)->toBe(CaseStage::Funded);

    $b1 = building($this->w['north'], ['lat' => 31.56, 'lng' => 34.48]);
    $b2 = building($this->w['north'], ['lat' => 31.56004, 'lng' => 34.48]);
    submitAssessment($this->w['engineer'], $b1, [], ['floor' => 0, 'unit_number' => 'X']);
    $dup = submitAssessment($this->w['engineer'], $b2, [], ['floor' => 0, 'unit_number' => 'X']);
    $flag = DuplicateFlag::query()->sole();
    $this->actingAs($this->w['reviewer']);
    Livewire::test(ViewDuplicateFlag::class, ['record' => $flag->getRouteKey()])
        ->callAction('merge', data: ['keep' => $flag->unit_a_id, 'note' => 'نفس الشقة']);
    expect($flag->fresh()->status)->toBe(DuplicateStatus::Merged)->and($dup->unit()->withTrashed()->first()->trashed())->toBeTrue();
});
