<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Field\SubmitAssessment;
use App\Enums\AssessmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Support\OwnerId;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->w = imar());

it('returning keeps the current data as a version and increases version', function () {
    $p = assessmentPayload(building($this->w['north']));
    $a = app(SubmitAssessment::class)->handle($p, $this->w['engineer'])['assessment'];
    $a = app(ReviewAssessment::class)->return($a, $this->w['reviewer'], 'أرفق صورة للسقف');

    expect($a->status)->toBe(AssessmentStatus::Returned)->and($a->version)->toBe(2)->and($a->review_note)->toBe('أرفق صورة للسقف')
        ->and($a->versions)->toHaveCount(1)
        ->and($a->versions->first()->version)->toBe(1)
        ->and($a->versions->first()->snapshot['estimated_cost'])->toBe(50500)
        ->and($a->versions->first()->snapshot['damage_level'])->toBe('partial');

    // the engineer corrects and re-sends with the current version → updated in place, back to the queue
    $p['version'] = 2;
    $p['damage_level'] = 'severe';
    $p['items'] = [['code' => 'MS-01', 'quantity' => 20]];
    $r = app(SubmitAssessment::class)->handle($p, $this->w['engineer']);
    expect($r['status'])->toBe('updated')
        ->and($r['assessment']->status)->toBe(AssessmentStatus::Submitted)
        ->and($r['assessment']->estimated_cost)->toBe(56000)
        ->and($r['assessment']->items)->toHaveCount(1)
        ->and($r['assessment']->id)->toBe($a->id);

    // a second return produces version 3 and keeps both earlier versions
    $a = app(ReviewAssessment::class)->return($r['assessment'], $this->w['reviewer'], 'المساحة غير مطابقة');
    expect($a->version)->toBe(3)->and($a->versions()->pluck('version')->all())->toBe([1, 2]);
});

it('a stale re-send of a returned assessment changes nothing', function () {
    $p = assessmentPayload(building($this->w['north']));
    $a = app(SubmitAssessment::class)->handle($p, $this->w['engineer'])['assessment'];
    app(ReviewAssessment::class)->return($a, $this->w['reviewer'], 'ملاحظة');
    $r = app(SubmitAssessment::class)->handle($p + ['version' => 1], $this->w['engineer']);

    expect($r['status'])->toBe('unchanged')->and($r['assessment']->status)->toBe(AssessmentStatus::Returned);
});

it('only reviewers of the area (or admins) review, and only submitted assessments', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']));
    $review = app(ReviewAssessment::class);

    expect(fn () => $review->approve($a, $this->w['reviewerSouth']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $review->approve($a, $this->w['engineer']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $review->approve($a, $this->w['partnerUser']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $review->return($a, $this->w['reviewer'], '  '))->toThrow(BusinessRuleException::class);

    $review->approve($a, $this->w['admin']);
    expect(fn () => $review->reject($a->fresh(), $this->w['reviewer'], 'متأخر'))->toThrow(BusinessRuleException::class);
});

it('a rejected assessment lets the unit be surveyed again; otherwise one active assessment per unit', function () {
    $b = building($this->w['north']);
    $a = submitAssessment($this->w['engineer'], $b, [], ['floor' => 4, 'unit_number' => '7']);
    expect(fn () => submitAssessment($this->w['engineer'], $b, [], ['floor' => 4, 'unit_number' => '7']))->toThrow(BusinessRuleException::class);

    app(ReviewAssessment::class)->reject($a, $this->w['reviewer'], 'ليست وحدة سكنية');
    $again = submitAssessment($this->w['engineer'], $b, [], ['floor' => 4, 'unit_number' => '7']);
    expect($again->housing_unit_id)->toBe($a->housing_unit_id)->and($again->status)->toBe(AssessmentStatus::Submitted);
});

it('engineers submit only in their assigned areas', function () {
    submitAssessment($this->w['engineerSouth'], building($this->w['north']));
})->throws(BusinessRuleException::class);

it('stores the owner ID encrypted, with a matching hash', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']), [], ['owner_national_id' => '001234567']);
    $raw = DB::table('housing_units')->where('id', $a->housing_unit_id)->first();

    expect($raw->owner_national_id)->not->toContain('1234567')
        ->and($a->unit->owner_national_id)->toBe('001234567')
        ->and($raw->owner_id_hash)->toBe(OwnerId::hash('001234567'));
});
