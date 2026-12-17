<?php

use App\Actions\Progress\RebuildStudentProgress;
use App\Actions\Progress\SeedPriorMemorization;
use App\Actions\Recitations\RecordRecitation;
use App\Enums\PageStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PageProgress;
use App\Models\Plan;
use App\Models\Recitation;
use App\Queries\MushafMap;
use App\Queries\ReviewToday;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->s = circleSetup();
    $this->student = $this->s['student'];
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Gaza'));
});

afterEach(fn () => Carbon::setTestNow());

it('records a recitation with computed pages and updates every covered page (acceptance: review engine)', function () {
    $r = recite($this->student, ['grade' => 4]);

    expect($r->from_page)->toBe(2)->and($r->to_page)->toBe(21)->and($r->pages_count)->toBe(20);
    $rows = PageProgress::where('student_id', $this->student->id)->orderBy('page')->get();
    expect($rows)->toHaveCount(20)
        ->and($rows->first()->page)->toBe(2)
        ->and($rows->last()->page)->toBe(21)
        ->and($rows->every(fn ($p) => $p->status === PageStatus::Memorized && $p->last_grade === 4 && $p->due_on->toDateString() === '2026-12-24'))->toBeTrue();
});

it('sets the due date by grade: 5→14, 4→7, 3→3, ≤2→1 and weak', function (int $grade, string $due, PageStatus $status) {
    recite($this->student, ['grade' => $grade, 'from_surah' => 1, 'from_ayah' => 1, 'to_surah' => 1, 'to_ayah' => 7]);
    $p = PageProgress::where('student_id', $this->student->id)->where('page', 1)->sole();

    expect($p->due_on->toDateString())->toBe($due)->and($p->status)->toBe($status);
})->with([
    [5, '2026-12-31', PageStatus::Memorized],
    [4, '2026-12-24', PageStatus::Memorized],
    [3, '2026-12-20', PageStatus::Memorized],
    [2, '2026-12-18', PageStatus::Weak],
    [1, '2026-12-18', PageStatus::Weak],
]);

it('lifts a weak page back to memorized when it is recited well', function () {
    recite($this->student, ['grade' => 2, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7]);
    recite($this->student, ['grade' => 5, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7, 'type' => 'near_review']);
    $p = PageProgress::where('student_id', $this->student->id)->where('page', 1)->sole();

    expect($p->status)->toBe(PageStatus::Memorized)->and($p->times_recited)->toBe(2)->and($p->last_grade)->toBe(5);
});

it('does not let an older recitation synced late overwrite a newer result', function () {
    recite($this->student, ['grade' => 5, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7]);
    recite($this->student, ['grade' => 1, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7, 'recited_on' => '2026-12-10']);
    $p = PageProgress::where('student_id', $this->student->id)->where('page', 1)->sole();

    expect($p->last_grade)->toBe(5)->and($p->status)->toBe(PageStatus::Memorized)->and($p->times_recited)->toBe(2);
});

it('reports review_due once the due date arrives (effective status) and the daily command stores it', function () {
    recite($this->student, ['grade' => 3, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7]); // due 12-20
    $p = PageProgress::where('page', 1)->sole();
    expect($p->effectiveStatus(Carbon::parse('2026-12-19')))->toBe(PageStatus::Memorized)
        ->and($p->effectiveStatus(Carbon::parse('2026-12-20')))->toBe(PageStatus::ReviewDue);

    Carbon::setTestNow(Carbon::parse('2026-12-21 08:00', 'Asia/Gaza'));
    $this->artisan('halaqat:refresh-due')->assertSuccessful();
    expect($p->fresh()->status)->toBe(PageStatus::ReviewDue);
});

it('builds today\'s review wird from the oldest due pages up to the plan limit', function () {
    // Pages 2..21 recited 20 days ago with grade 3 → all due since 17 days; page 1 weak yesterday (due today).
    recite($this->student, ['grade' => 3, 'recited_on' => '2026-11-27']);
    recite($this->student, ['grade' => 2, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7, 'recited_on' => '2026-12-16']);
    Plan::where('student_id', $this->student->id)->update(['daily_review_pages' => 5]);

    $w = app(ReviewToday::class)->for($this->student->fresh('plan'));

    expect($w['limit'])->toBe(5)
        ->and($w['due_total'])->toBe(21)
        ->and(array_column($w['pages'], 'page'))->toBe([2, 3, 4, 5, 6]) // oldest first; page 1 is due later (today)
        ->and($w['ranges'])->toHaveCount(1)
        ->and($w['ranges'][0])->toMatchArray(['from' => 2, 'to' => 6]);
});

it('puts weak pages first among pages due on the same day and groups non-consecutive pages into ranges', function () {
    recite($this->student, ['grade' => 3, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7, 'recited_on' => '2026-12-10']); // p1 due 12-13
    recite($this->student, ['grade' => 2, 'from_surah' => 2, 'from_ayah' => 1, 'to_surah' => 2, 'to_ayah' => 5, 'recited_on' => '2026-12-12']); // p2 weak due 12-13
    recite($this->student, ['grade' => 3, 'from_surah' => 2, 'from_ayah' => 25, 'to_surah' => 2, 'to_ayah' => 29, 'recited_on' => '2026-12-10']); // p5 due 12-13
    Plan::where('student_id', $this->student->id)->update(['daily_review_pages' => 1]);

    $w = app(ReviewToday::class)->for($this->student->fresh('plan'));
    expect(array_column($w['pages'], 'page'))->toBe([2])
        ->and($w['pages'][0]['status'])->toBe('weak');

    Plan::where('student_id', $this->student->id)->update(['daily_review_pages' => 10]);
    $w = app(ReviewToday::class)->for($this->student->fresh('plan'));
    expect(array_map(fn ($r) => [$r['from'], $r['to']], $w['ranges']))->toBe([[1, 2], [5, 5]]);
});

it('returns an empty wird when nothing is due and uses the default limit without a plan', function () {
    $w = app(ReviewToday::class)->for($this->s['other']);
    expect($w['pages'])->toBe([])->and($w['limit'])->toBe(Plan::DEFAULT_REVIEW_PAGES)->and($w['due_total'])->toBe(0);
});

it('produces a 604-cell mushaf map with per-juz and total counts (acceptance: map)', function () {
    recite($this->student, ['grade' => 4]); // pages 2..21
    recite($this->student, ['grade' => 1, 'from_surah' => 114, 'from_ayah' => 1, 'to_surah' => 114, 'to_ayah' => 6]); // page 604 weak

    $m = app(MushafMap::class)->for($this->student);
    expect($m['pages'])->toHaveCount(604)
        ->and($m['juz'])->toHaveCount(30)
        ->and($m['totals'])->toBe(['memorized' => 20, 'review_due' => 0, 'weak' => 1, 'none' => 583])
        ->and($m['pages'][603]['status'])->toBe('weak')
        ->and($m['juz'][0])->toMatchArray(['juz' => 1, 'memorized' => 20, 'none' => 1, 'total' => 21]);
    $compact = MushafMap::compact($m['pages']);
    expect(strlen($compact))->toBe(604)->and($compact[0])->toBe('-')->and($compact[1])->toBe('m')->and($compact[603])->toBe('w');
});

it('seeds prior memorization in the plan direction with due dates spread over two weeks', function () {
    $this->student->update(['prior_pages' => 23]);
    $n = app(SeedPriorMemorization::class)->handle($this->student->fresh('plan'), Carbon::parse('2026-12-17'));

    $pages = PageProgress::where('student_id', $this->student->id)->orderBy('page')->get();
    expect($n)->toBe(23)->and($pages->first()->page)->toBe(582)->and($pages->last()->page)->toBe(604)
        ->and($pages->min('due_on')->toDateString())->toBe('2026-12-18')
        ->and($pages->max('due_on')->toDateString())->toBe('2026-12-31');

    $this->student->plan->update(['direction' => 'from_baqarah']);
    PageProgress::query()->delete();
    app(SeedPriorMemorization::class)->handle($this->student->fresh('plan'));
    expect(PageProgress::min('page'))->toBe(1)->and(PageProgress::max('page'))->toBe(23);
});

it('rebuilds progress after a recitation is deleted', function () {
    recite($this->student, ['grade' => 4, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7]);
    $bad = recite($this->student, ['grade' => 1, 'from_surah' => 1, 'to_surah' => 1, 'to_ayah' => 7]);
    expect(PageProgress::where('page', 1)->sole()->status)->toBe(PageStatus::Weak);

    $bad->delete();
    app(RebuildStudentProgress::class)->handle($this->student);
    expect(PageProgress::where('page', 1)->sole()->status)->toBe(PageStatus::Memorized)
        ->and(PageProgress::where('page', 1)->sole()->last_grade)->toBe(4);
});

it('is idempotent by client_uuid and refuses a uuid reused for another student', function () {
    $payload = recitationPayload($this->student);
    $a = app(RecordRecitation::class)->handle($payload);
    $b = app(RecordRecitation::class)->handle($payload);
    expect($a['created'])->toBeTrue()->and($b['created'])->toBeFalse()->and($b['recitation']->id)->toBe($a['recitation']->id)
        ->and(Recitation::count())->toBe(1);

    app(RecordRecitation::class)->handle(['student_id' => $this->s['other']->id] + $payload);
})->throws(BusinessRuleException::class);

it('rejects invalid grades and future dates', function (array $over) {
    recite($this->student, $over);
})->with([
    'grade 0' => [['grade' => 0]],
    'grade 6' => [['grade' => 6]],
    'in two days' => [['recited_on' => '2026-12-19']],
])->throws(BusinessRuleException::class);
