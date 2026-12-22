<?php

use App\Actions\Appeals\SubmitAppeal;
use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Actions\Duplicates\ResolveDuplicate;
use App\Actions\Field\SubmitAssessment;
use App\Enums\AppealStatus;
use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Appeals\Pages\ListAppeals;
use App\Filament\Resources\Assessments\Pages\ViewAssessment;
use App\Filament\Resources\Cases\Pages\ViewCaseFile;
use App\Filament\Resources\HousingUnits\Pages\EditHousingUnit;
use App\Models\Allocation;
use App\Models\Assessment;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;
use App\Queries\Stats;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

// A day lived as the field engineer, the case manager and the waiting family.

beforeEach(function () {
    $this->w = imar();
});

/** The same home surveyed twice from two GPS points 6 m apart. @return array{0: Assessment, 1: Assessment, 2: DuplicateFlag} */
function twice(array $w): array
{
    $a = submitAssessment($w['engineer'], building($w['north']), [], ['floor' => 2, 'unit_number' => '7']);
    $b = submitAssessment($w['engineer'], building($w['north'], ['lat' => 31.520054]), [], ['floor' => 2, 'unit_number' => '7']);

    return [$a, $b, DuplicateFlag::query()->sole()];
}

function approvedCase(array $w, Assessment $a): CaseFile
{
    app(ReviewAssessment::class)->approve($a, $w['reviewer']);

    return app(AdvanceCase::class)->handle($a->unit->case->fresh(), CaseStage::Approved, $w['reviewer'])->fresh();
}

it('never archives a home whose file has money or an unanswered appeal', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']), [], ['floor' => 2, 'unit_number' => '7']);
    $case = approvedCase($this->w, $a);
    app(AllocateFunds::class)->handle($case, $this->w['partner'], 500000, $this->w['admin']);
    // a second engineer surveys the same home again, weeks later
    $late = submitAssessment($this->w['engineer'], building($this->w['north'], ['lat' => 31.520054]), [], ['floor' => 2, 'unit_number' => '7']);
    $flag = DuplicateFlag::query()->sole();

    expect(fn () => app(ResolveDuplicate::class)->merge($flag, $late->housing_unit_id, $this->w['reviewer']))
        ->toThrow(BusinessRuleException::class, $case->file_number);
    expect($case->fresh()->trashed())->toBeFalse();

    $lateCase = $late->unit->case;
    $appeal = app(SubmitAppeal::class)->handle($lateCase, 'المساحة المسجلة أقل من مساحة الشقة');
    expect(fn () => app(ResolveDuplicate::class)->merge($flag->fresh(), $a->housing_unit_id, $this->w['reviewer']))
        ->toThrow(BusinessRuleException::class, $lateCase->file_number);

    $appeal->update(['status' => AppealStatus::Rejected, 'response' => 'رد']);
    app(ResolveDuplicate::class)->merge($flag->fresh(), $a->housing_unit_id, $this->w['reviewer']);
    expect($lateCase->fresh()->trashed())->toBeTrue()->and($case->fresh()->funded_amount)->toBe(500000);
});

it('tells the family of a merged file what happened instead of "wrong code"', function () {
    [$a, $b, $flag] = twice($this->w);
    $b->unit->case->update(['owner_access_code' => '654321']);
    app(ResolveDuplicate::class)->merge($flag, $a->housing_unit_id, $this->w['reviewer']);
    $number = $b->unit()->withTrashed()->first()->case()->withTrashed()->first()->file_number;

    $r = $this->postJson('/api/v1/owner/login', ['file_number' => $number, 'access_code' => '654321'])->assertUnprocessable();
    expect($r->json('errors.file_number.0'))->toBe(__('imar.errors.owner_file_merged', ['file' => $a->unit->case->file_number]));
    // a wrong code learns nothing
    $r = $this->postJson('/api/v1/owner/login', ['file_number' => $number, 'access_code' => '000000'])->assertUnprocessable();
    expect($r->json('errors.file_number.0'))->toBe(__('imar.errors.owner_invalid'));
});

it('an archived duplicate leaves the review queue and the figures', function () {
    [$a, $b, $flag] = twice($this->w);
    app(ResolveDuplicate::class)->merge($flag, $a->housing_unit_id, $this->w['admin']);

    $s = Stats::for($this->w['admin']);
    expect($s->awaitingReview())->toBe(1)->and(array_sum($s->unitsByDamage()))->toBe(1);
    $this->actingAs($this->w['admin'])->get('/admin/assessments/'.$b->id)->assertNotFound();
});

it('one archived home does not block the whole batch of the engineer', function () {
    $b1 = building($this->w['north']);
    $b2 = building($this->w['north'], ['lat' => 31.520054]);
    $a = submitAssessment($this->w['engineer'], $b1, [], ['floor' => 2, 'unit_number' => '7']);
    $p = assessmentPayload($b2, [], ['floor' => 2, 'unit_number' => '7']);
    $dup = app(SubmitAssessment::class)->handle($p, $this->w['engineer'])['assessment'];
    app(ReviewAssessment::class)->return($dup, $this->w['reviewer'], 'صوّر السقف');
    app(ResolveDuplicate::class)->merge(DuplicateFlag::query()->sole(), $a->housing_unit_id, $this->w['reviewer']);

    Sanctum::actingAs($this->w['engineer']);
    $r = $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [
        ['version' => 2] + $p,
        assessmentPayload($b2, [], ['floor' => 2, 'unit_number' => '7']),
        assessmentPayload($b2, [], ['floor' => 3, 'unit_number' => '1']),
    ]])->assertOk();
    expect($r->json('results.*.status'))->toBe(['error', 'error', 'created'])
        ->and($r->json('results.0.errors.unit.0'))->toBe(__('imar.errors.unit_merged'));
});

it('keeps a survey taken with a phone clock that runs ahead', function () {
    Sanctum::actingAs($this->w['engineer']);
    $p = assessmentPayload(building($this->w['north']), ['captured_at' => now()->addHours(3)->toIso8601String()]);
    $this->postJson('/api/v1/field/assessments/batch', ['assessments' => [$p]])->assertOk()->assertJsonPath('results.0.status', 'created');
    expect(Assessment::query()->sole()->captured_at->toIso8601String())->toBe(now()->utc()->toIso8601String());
});

it('two allocations at the same moment both count, dated by the local day', function () {
    $case = approvedCase($this->w, submitAssessment($this->w['engineer'], building($this->w['north'])));
    [$one, $two] = [CaseFile::query()->find($case->id), CaseFile::query()->find($case->id)];
    Date::setTestNow(CarbonImmutable::parse('2026-12-18 00:30', 'Asia/Gaza'));
    app(AllocateFunds::class)->handle($one, $this->w['partner'], 10000, $this->w['admin']);
    app(AllocateFunds::class)->handle($two, $this->w['partner'], 5000, $this->w['admin']);

    expect($case->fresh()->funded_amount)->toBe(15000)
        ->and(Allocation::query()->pluck('allocated_on')->map->toDateString()->unique()->all())->toBe(['2026-12-18']);
});

it('asks again before recording more than the estimate, because it cannot be undone', function () {
    $case = approvedCase($this->w, submitAssessment($this->w['engineer'], building($this->w['north'])));
    $this->actingAs($this->w['admin']);
    $page = Livewire::test(ViewCaseFile::class, ['record' => $case->getRouteKey()]);
    $data = ['partner_id' => $this->w['partner']->id, 'amount' => $case->estimated_cost, 'allocated_on' => '2026-12-17']; // 100 times the estimate
    $page->callAction('allocate', data: $data)->assertHasActionErrors(['over_estimate']);
    expect($case->fresh()->funded_amount)->toBe(0);
    $page->setActionData($data + ['over_estimate' => true])->callMountedAction()->assertHasNoActionErrors();
    expect($case->fresh()->funded_amount)->toBe($case->estimated_cost * 100);
});

it('a returned survey of an engineer who left can be closed so the home is surveyed again', function () {
    $b = building($this->w['north']);
    $a = submitAssessment($this->w['engineer'], $b, [], ['floor' => 1, 'unit_number' => '4']);
    app(ReviewAssessment::class)->return($a, $this->w['reviewer'], 'صوّر السقف');

    $this->actingAs($this->w['reviewer']);
    Livewire::test(ViewAssessment::class, ['record' => $a->getRouteKey()])
        ->assertActionHidden('approve')->assertActionHidden('return')
        ->callAction('reject', data: ['note' => 'المهندس ترك العمل']);
    expect($a->fresh()->status)->toBe(AssessmentStatus::Rejected);

    // the family reads that a new visit is needed
    Sanctum::actingAs($a->unit->case, ['owner'], 'sanctum');
    $this->getJson('/api/v1/owner/case')->assertOk()->assertJsonPath('data.stage_help', __('imar.owner.resurvey'));
    app('auth')->forgetGuards();

    $new = submitAssessment($this->w['engineer'], $b, [], ['floor' => 1, 'unit_number' => '4']);
    expect($new->housing_unit_id)->toBe($a->housing_unit_id);
});

it('correcting a home on the dashboard looks for duplicates again, and refuses a number already used', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']), [], ['floor' => 2, 'unit_number' => '7']);
    $b2 = building($this->w['north'], ['lat' => 31.520054]);
    $b = submitAssessment($this->w['engineer'], $b2, [], ['floor' => 2, 'unit_number' => '1']);
    submitAssessment($this->w['engineer'], $b2, [], ['floor' => 2, 'unit_number' => '3']);
    expect(DuplicateFlag::query()->count())->toBe(0);

    $this->actingAs($this->w['admin']);
    $page = Livewire::test(EditHousingUnit::class, ['record' => $b->unit->getRouteKey()]);
    $page->fillForm(['unit_number' => '3'])->call('save')->assertHasFormErrors(['unit_number']);
    $page->fillForm(['unit_number' => '7'])->call('save')->assertHasNoFormErrors();
    expect(DuplicateFlag::query()->sole()->unit_a_id)->toBe($a->housing_unit_id);
});

it('the family does not read internal review notes or partner amounts', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']));
    app(ReviewAssessment::class)->approve($a, $this->w['reviewer'], 'المالك يبالغ في المساحة');
    $case = app(AdvanceCase::class)->handle($a->unit->case->fresh(), CaseStage::Approved, $this->w['reviewer'], 'نتصل بكم قبل بدء العمل');
    app(AllocateFunds::class)->handle($case->fresh(), $this->w['partner'], 77700, $this->w['admin']);

    Sanctum::actingAs($case->fresh(), ['owner'], 'sanctum');
    $notes = $this->getJson('/api/v1/owner/case')->assertOk()->json('data.timeline.*.note');
    expect($notes)->toBe([null, null, 'نتصل بكم قبل بدء العمل', null]);
});

it('the reviewer sees the photos the family attached before answering', function () {
    Storage::fake('local');
    $case = submitAssessment($this->w['engineer'], building($this->w['north']))->unit->case;
    $appeal = app(SubmitAppeal::class)->handle($case, 'السقف متضرر أكثر مما كُتب', [UploadedFile::fake()->image('roof.jpg')]);

    $this->actingAs($this->w['reviewer']);
    Livewire::test(ListAppeals::class)->mountTableAction('respond', $appeal)->assertMountedActionModalSee(route('media.appeal', [$appeal, 0]));
    $this->get('/admin/cases/'.$case->id)->assertOk()->assertSee(route('media.appeal', [$appeal, 0]), false);
});

it('warns before approving while photos are missing or still uploading', function () {
    $a = submitAssessment($this->w['engineer'], building($this->w['north']));
    $this->actingAs($this->w['reviewer']);
    Livewire::test(ViewAssessment::class, ['record' => $a->getRouteKey()])
        ->mountAction('approve')->assertMountedActionModalSee(__('admin.help.approve_no_photos'));
});
