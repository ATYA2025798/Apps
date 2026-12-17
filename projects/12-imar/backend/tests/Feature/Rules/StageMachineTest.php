<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Actions\Cases\AssignPartner;
use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Models\CaseEvent;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;

beforeEach(function () {
    $this->w = imar();
    $this->a = submitAssessment($this->w['engineer'], building($this->w['north']));
    $this->case = $this->a->unit->case;
});

function verifiedCase(array $w, $a): CaseFile
{
    app(ReviewAssessment::class)->approve($a, $w['reviewer']);

    return $a->unit->case->fresh();
}

it('opens one case per unit at "surveyed" with a file number and a first timeline entry', function () {
    expect($this->case->stage)->toBe(CaseStage::Surveyed)
        ->and($this->case->file_number)->toMatch('/^IM-\d{4}-\d{6}$/')
        ->and($this->case->events)->toHaveCount(1)
        ->and($this->case->events->first()->from_stage)->toBeNull()
        ->and($this->case->events->first()->user_id)->toBe($this->w['engineer']->id);
});

it('approving the assessment verifies the case (reviewer, logged)', function () {
    $case = verifiedCase($this->w, $this->a);
    expect($case->stage)->toBe(CaseStage::Verified)
        ->and($case->events->last()->to_stage)->toBe(CaseStage::Verified)
        ->and($case->events->last()->user_id)->toBe($this->w['reviewer']->id);
});

it('never skips a stage', function (CaseStage $to) {
    $case = verifiedCase($this->w, $this->a);
    app(AdvanceCase::class)->handle($case, $to, $this->w['admin']);
})->with([CaseStage::Funded, CaseStage::InProgress, CaseStage::HandedOver, CaseStage::Closed, CaseStage::Surveyed, CaseStage::Verified])
    ->throws(BusinessRuleException::class);

it('cannot verify before the assessment is approved', function () {
    app(AdvanceCase::class)->handle($this->case, CaseStage::Verified, $this->w['admin']);
})->throws(BusinessRuleException::class, 'اعتماد');

it('requires the right role for each move', function () {
    $case = verifiedCase($this->w, $this->a);
    $advance = app(AdvanceCase::class);

    // approved: reviewer of the area or admin — not the engineer, a partner or the other area's reviewer
    foreach (['engineer', 'partnerUser', 'reviewerSouth'] as $who) {
        expect(fn () => $advance->handle($case, CaseStage::Approved, $this->w[$who]))->toThrow(BusinessRuleException::class);
    }
    $case = $advance->handle($case, CaseStage::Approved, $this->w['reviewer']);

    // funded: only with an allocation, and the allocation moves it
    expect(fn () => $advance->handle($case, CaseStage::Funded, $this->w['admin']))->toThrow(BusinessRuleException::class);
    app(AllocateFunds::class)->handle($case, $this->w['partner'], 50500, $this->w['admin']);
    $case->refresh();
    expect($case->stage)->toBe(CaseStage::Funded)->and($case->partner_id)->toBe($this->w['partner']->id);

    // in_progress / handed_over: only the assigned partner
    foreach (['admin', 'reviewer', 'otherPartnerUser'] as $who) {
        expect(fn () => $advance->handle($case, CaseStage::InProgress, $this->w[$who]))->toThrow(BusinessRuleException::class);
    }
    $case = $advance->handle($case, CaseStage::InProgress, $this->w['partnerUser']);
    $case = $advance->handle($case, CaseStage::HandedOver, $this->w['partnerUser']);

    // closed: admin
    expect(fn () => $advance->handle($case, CaseStage::Closed, $this->w['partnerUser']))->toThrow(BusinessRuleException::class);
    $case = $advance->handle($case, CaseStage::Closed, $this->w['admin']);

    $path = $case->events()->get()->map(fn (CaseEvent $e) => $e->to_stage->value)->all();
    expect($path)->toBe(['surveyed', 'verified', 'approved', 'funded', 'in_progress', 'handed_over', 'closed'])
        ->and($case->events()->get()->pluck('user_id')->filter()->count())->toBe(7);
});

it('cannot approve a case with an open duplicate flag', function () {
    $case = verifiedCase($this->w, $this->a);
    DuplicateFlag::query()->create([
        'unit_a_id' => $this->a->housing_unit_id, 'unit_b_id' => submitAssessment($this->w['engineerSouth'], building($this->w['south']))->housing_unit_id,
        'reason' => 'owner_id', 'status' => 'open',
    ]);
    app(AdvanceCase::class)->handle($case, CaseStage::Approved, $this->w['reviewer']);
})->throws(BusinessRuleException::class);

it('lets a partner fund only cases assigned to it', function () {
    $case = app(AdvanceCase::class)->handle(verifiedCase($this->w, $this->a), CaseStage::Approved, $this->w['reviewer']);
    $allocate = app(AllocateFunds::class);

    expect(fn () => $allocate->handle($case, $this->w['partner'], 1000, $this->w['partnerUser']))->toThrow(BusinessRuleException::class);
    app(AssignPartner::class)->handle($case, $this->w['partner'], $this->w['admin']);
    expect(fn () => $allocate->handle($case->fresh(), $this->w['otherPartner'], 1000, $this->w['otherPartnerUser']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $allocate->handle($case->fresh(), $this->w['otherPartner'], 1000, $this->w['admin']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $allocate->handle($case->fresh(), $this->w['partner'], 0, $this->w['partnerUser']))->toThrow(BusinessRuleException::class);

    $allocate->handle($case->fresh(), $this->w['partner'], 30000, $this->w['partnerUser']);
    $allocate->handle($case->fresh(), $this->w['partner'], 20500, $this->w['partnerUser']);
    $case->refresh();
    expect($case->stage)->toBe(CaseStage::Funded)->and($case->funded_amount)->toBe(50500)
        ->and($case->events()->where('to_stage', 'funded')->count())->toBe(1);
});

it('cannot allocate before approval or reassign the partner after funding', function () {
    expect(fn () => app(AllocateFunds::class)->handle($this->case, $this->w['partner'], 1000, $this->w['admin']))->toThrow(BusinessRuleException::class);
    $case = app(AdvanceCase::class)->handle(verifiedCase($this->w, $this->a), CaseStage::Approved, $this->w['reviewer']);
    app(AllocateFunds::class)->handle($case, $this->w['partner'], 1000, $this->w['admin']);
    expect(fn () => app(AssignPartner::class)->handle($case->fresh(), $this->w['otherPartner'], $this->w['admin']))->toThrow(BusinessRuleException::class);
});

it('keeps the timeline append-only', function () {
    $e = $this->case->events()->first();
    expect(fn () => $e->update(['note' => 'تعديل']))->toThrow(LogicException::class)
        ->and(fn () => $e->delete())->toThrow(LogicException::class);
});
