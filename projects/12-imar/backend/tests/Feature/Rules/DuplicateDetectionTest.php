<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Duplicates\ResolveDuplicate;
use App\Actions\Field\SubmitAssessment;
use App\Enums\AssessmentStatus;
use App\Enums\DuplicateReason;
use App\Enums\DuplicateStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;

beforeEach(fn () => $this->w = imar());

/** Two buildings ~$metres apart (north-south). */
function pair(array $w, float $metres, float $baseLng = 34.44): array
{
    $a = building($w['north'], ['lat' => 31.5200000, 'lng' => $baseLng]);
    $b = building($w['north'], ['lat' => 31.5200000 + $metres / 111195, 'lng' => $baseLng]);

    return [$a, $b];
}

it('flags another unit with the same floor and number within 15 m', function () {
    [$b1, $b2] = pair($this->w, 9);
    submitAssessment($this->w['engineer'], $b1, [], ['floor' => 2, 'unit_number' => '5']);
    $second = submitAssessment($this->w['engineer'], $b2, [], ['floor' => 2, 'unit_number' => '5']);

    $flag = DuplicateFlag::query()->sole();
    expect($flag->reason)->toBe(DuplicateReason::Distance)
        ->and($flag->status)->toBe(DuplicateStatus::Open)
        ->and($flag->distance_m)->toEqualWithDelta(9, 0.2)
        ->and($second->unit->hasOpenDuplicateFlag())->toBeTrue();
});

it('does not flag beyond 15 m, or a different floor or number', function () {
    [$b1, $b2] = pair($this->w, 20);
    submitAssessment($this->w['engineer'], $b1, [], ['floor' => 2, 'unit_number' => '5']);
    submitAssessment($this->w['engineer'], $b2, [], ['floor' => 2, 'unit_number' => '5']);
    [$b3, $b4] = pair($this->w, 5, 34.45); // ~950 m away from the first pair
    submitAssessment($this->w['engineer'], $b3, [], ['floor' => 1, 'unit_number' => '5']);
    submitAssessment($this->w['engineer'], $b4, [], ['floor' => 2, 'unit_number' => '5']);
    submitAssessment($this->w['engineer'], $b4, [], ['floor' => 1, 'unit_number' => '6']);

    expect(DuplicateFlag::query()->count())->toBe(0);
});

it('flags the same owner ID in another building, even in another area', function () {
    submitAssessment($this->w['engineer'], building($this->w['north']), [], ['owner_national_id' => '00 777 1234']);
    submitAssessment($this->w['engineerSouth'], building($this->w['south'], ['lat' => 31.44, 'lng' => 34.38]), [], ['owner_national_id' => '007771234']);

    expect(DuplicateFlag::query()->sole()->reason)->toBe(DuplicateReason::OwnerId);
});

it('records "both" when distance and owner ID match', function () {
    [$b1, $b2] = pair($this->w, 4);
    submitAssessment($this->w['engineer'], $b1, [], ['floor' => 0, 'unit_number' => 'A', 'owner_national_id' => '001112223']);
    submitAssessment($this->w['engineer'], $b2, [], ['floor' => 0, 'unit_number' => 'A', 'owner_national_id' => '001112223']);

    expect(DuplicateFlag::query()->sole()->reason)->toBe(DuplicateReason::Both);
});

it('blocks approval while a flag is open, and allows it once dismissed', function () {
    [$b1, $b2] = pair($this->w, 8);
    $a1 = submitAssessment($this->w['engineer'], $b1, [], ['floor' => 3, 'unit_number' => '9']);
    submitAssessment($this->w['engineer'], $b2, [], ['floor' => 3, 'unit_number' => '9']);

    expect(fn () => app(ReviewAssessment::class)->approve($a1, $this->w['reviewer']))->toThrow(BusinessRuleException::class);

    app(ResolveDuplicate::class)->dismiss(DuplicateFlag::query()->sole(), $this->w['reviewer'], 'شقتان متقابلتان');
    expect(app(ReviewAssessment::class)->approve($a1->fresh(), $this->w['reviewer'])->status)->toBe(AssessmentStatus::Approved);
});

it('a dismissed pair is not flagged again when re-sent', function () {
    [$b1, $b2] = pair($this->w, 8);
    submitAssessment($this->w['engineer'], $b1, [], ['floor' => 3, 'unit_number' => '9']);
    $p = assessmentPayload($b2, [], ['floor' => 3, 'unit_number' => '9']);
    app(SubmitAssessment::class)->handle($p, $this->w['engineer']);
    app(ResolveDuplicate::class)->dismiss(DuplicateFlag::query()->sole(), $this->w['admin'], 'مختلفتان');
    $r = app(SubmitAssessment::class)->handle($p, $this->w['engineer']);

    expect($r['flags'])->toBe([])->and(DuplicateFlag::query()->open()->count())->toBe(0);
});

it('merging archives the other unit and its case, and closes its other open flags', function () {
    [$b1, $b2] = pair($this->w, 6);
    $keep = submitAssessment($this->w['engineer'], $b1, [], ['floor' => 1, 'unit_number' => '1', 'owner_national_id' => '009990001']);
    $drop = submitAssessment($this->w['engineer'], $b2, [], ['floor' => 1, 'unit_number' => '1', 'owner_national_id' => '009990002']);
    // a third unit elsewhere shares the dropped unit's owner → a second flag on the dropped unit
    submitAssessment($this->w['engineerSouth'], building($this->w['south'], ['lat' => 31.44, 'lng' => 34.38]), [], ['owner_national_id' => '009990002']);
    expect(DuplicateFlag::query()->open()->count())->toBe(2);

    $flag = DuplicateFlag::query()->where('reason', 'distance')->sole();
    app(ResolveDuplicate::class)->merge($flag, $keep->housing_unit_id, $this->w['reviewer'], 'نفس الشقة');

    $dropped = $drop->unit()->withTrashed()->first();
    expect($dropped->trashed())->toBeTrue()
        ->and($dropped->merged_into_id)->toBe($keep->housing_unit_id)
        ->and(CaseFile::withTrashed()->where('housing_unit_id', $dropped->id)->first()->trashed())->toBeTrue()
        ->and(DuplicateFlag::query()->open()->count())->toBe(0)
        ->and($keep->unit->fresh()->hasOpenDuplicateFlag())->toBeFalse();
});

it('only a reviewer of the area or an admin resolves flags', function () {
    [$b1, $b2] = pair($this->w, 6);
    submitAssessment($this->w['engineer'], $b1, [], ['floor' => 1, 'unit_number' => '1']);
    submitAssessment($this->w['engineer'], $b2, [], ['floor' => 1, 'unit_number' => '1']);
    $flag = DuplicateFlag::query()->sole();

    expect(fn () => app(ResolveDuplicate::class)->dismiss($flag, $this->w['reviewerSouth']))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(ResolveDuplicate::class)->dismiss($flag, $this->w['engineer']))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(ResolveDuplicate::class)->merge($flag, 999999, $this->w['admin']))->toThrow(BusinessRuleException::class);
    app(ResolveDuplicate::class)->dismiss($flag, $this->w['reviewer']);
    expect(fn () => app(ResolveDuplicate::class)->dismiss($flag->fresh(), $this->w['admin']))->toThrow(BusinessRuleException::class);
});
