<?php

use App\Actions\Appeals\RespondToAppeal;
use App\Actions\Appeals\SubmitAppeal;
use App\Enums\AppealStatus;
use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->w = imar();
    $this->case = submitAssessment($this->w['engineer'], building($this->w['north']))->unit->case;
});

it('allows one open appeal per case at a time', function () {
    $first = app(SubmitAppeal::class)->handle($this->case, 'المساحة المسجلة أقل من الحقيقية');
    expect(fn () => app(SubmitAppeal::class)->handle($this->case, 'اعتراض ثانٍ'))->toThrow(BusinessRuleException::class);

    app(RespondToAppeal::class)->handle($first, AppealStatus::Rejected, 'البيانات صحيحة', $this->w['reviewer']);
    $second = app(SubmitAppeal::class)->handle($this->case, 'أطلب إعادة الكشف');
    expect($second->status)->toBe(AppealStatus::Open)->and($this->case->appeals()->count())->toBe(2);
});

it('is idempotent by client_uuid', function () {
    $uuid = (string) Str::uuid();
    $a = app(SubmitAppeal::class)->handle($this->case, 'نص الاعتراض الأول', [], $uuid);
    $b = app(SubmitAppeal::class)->handle($this->case, 'نص الاعتراض الأول', [], $uuid);
    expect($b->id)->toBe($a->id)->and($this->case->appeals()->count())->toBe(1);
});

it('only a reviewer of the area or an admin responds, once, with a text', function () {
    $appeal = app(SubmitAppeal::class)->handle($this->case, 'نص الاعتراض');
    $respond = app(RespondToAppeal::class);
    expect(fn () => $respond->handle($appeal, AppealStatus::Accepted, 'ok', $this->w['reviewerSouth']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $respond->handle($appeal, AppealStatus::Accepted, '', $this->w['reviewer']))->toThrow(BusinessRuleException::class)
        ->and(fn () => $respond->handle($appeal, AppealStatus::Open, 'x', $this->w['reviewer']))->toThrow(BusinessRuleException::class);

    $done = $respond->handle($appeal, AppealStatus::Accepted, 'سيزورك مهندس', $this->w['reviewer']);
    expect($done->status)->toBe(AppealStatus::Accepted)->and($done->responded_by)->toBe($this->w['reviewer']->id)
        ->and(fn () => $respond->handle($done, AppealStatus::Rejected, 'x', $this->w['admin']))->toThrow(BusinessRuleException::class);
});
