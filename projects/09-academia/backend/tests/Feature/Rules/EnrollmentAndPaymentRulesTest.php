<?php

use App\Actions\Enrollments\DropEnrollment;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Groups\GenerateSessions;
use App\Actions\Payments\RecordPayment;
use App\Enums\EnrollmentStatus;
use App\Enums\InstallmentState;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPlan;
use App\Exceptions\BusinessRuleException;
use App\Models\Course;
use App\Models\Group;
use App\Models\Installment;
use App\Models\Student;
use App\Support\InstallmentReminder;

beforeEach(function () {
    $this->a = academy();
    $this->enroll = app(EnrollStudent::class);
});

it('creates one installment due today for a full payment', function () {
    $i = $this->a['enrollment']->installments;
    expect($i)->toHaveCount(1)->and($i[0]->amount_minor)->toBe(60000)->and($i[0]->due_date->toDateString())->toBe('2026-12-19')
        ->and($this->a['enrollment']->status)->toBe(EnrollmentStatus::Active)
        ->and($this->a['enrollment']->currency->value)->toBe('ILS');
});

it('applies the discount and splits installments monthly', function () {
    $e = $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Installments, 5000, 3);
    expect($e->price_minor)->toBe(55000)->and($e->list_price_minor)->toBe(60000)
        ->and($e->installments->pluck('amount_minor')->all())->toBe([18400, 18300, 18300])
        ->and($e->installments->pluck('due_date')->map->toDateString()->all())->toBe(['2026-12-19', '2027-01-19', '2027-02-19']);
});

it('refuses duplicates, full groups, finished groups, bad discounts and installment counts', function () {
    expect(fn () => $this->enroll->handle($this->a['student'], $this->a['group'], PaymentPlan::Full))->toThrow(BusinessRuleException::class, __('academia.enroll.duplicate'));
    expect(fn () => $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Full, 70000))->toThrow(BusinessRuleException::class, __('academia.enroll.bad_discount'));
    expect(fn () => $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Installments, 0, 1))->toThrow(BusinessRuleException::class, __('academia.enroll.bad_installments'));

    $this->a['group']->update(['capacity' => 1]);
    expect(fn () => $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Full))->toThrow(BusinessRuleException::class, __('academia.enroll.full'));

    $this->a['group']->update(['capacity' => 20, 'status' => 'finished']);
    expect(fn () => $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Full))->toThrow(BusinessRuleException::class, __('academia.enroll.group_finished'));
});

it('drops an active enrollment but not a completed one', function () {
    expect(app(DropEnrollment::class)->handle($this->a['enrollment'])->status)->toBe(EnrollmentStatus::Dropped);
    $this->a['enrollment']->update(['status' => EnrollmentStatus::Completed]);
    expect(fn () => app(DropEnrollment::class)->handle($this->a['enrollment']))->toThrow(BusinessRuleException::class);
});

it('records a payment with a sequential receipt and an ILS rate snapshot', function () {
    $pay = app(RecordPayment::class);
    $first = $pay->handle($this->a['enrollment']->installments[0], PaymentMethod::Cash, $this->a['registrar']);
    $usd = Course::factory()->create(['currency' => 'USD', 'price_minor' => 12000]);
    $g = Group::factory()->create(['code' => 'G-USD', 'course_id' => $usd->id, 'trainer_id' => $this->a['trainer']->id]);
    $e2 = $this->enroll->handle(Student::factory()->create(), $g, PaymentPlan::Full);
    $second = $pay->handle($e2->installments[0], PaymentMethod::Wallet, $this->a['registrar']);

    expect($first->receipt_no)->toBe('RC-2026-000001')->and($second->receipt_no)->toBe('RC-2026-000002')
        ->and($first->fx_rate_to_ils)->toBe(1.0)->and($second->fx_rate_to_ils)->toBe(3.65)
        ->and($first->received_by)->toBe($this->a['registrar']->id)
        ->and($this->a['enrollment']->refresh()->isFullyPaid())->toBeTrue();
    expect(fn () => $pay->handle($first, PaymentMethod::Cash, $this->a['registrar']))->toThrow(BusinessRuleException::class);
});

it('lists installments due within 3 days or overdue for reminders, excluding paid and dropped', function () {
    $e = $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Installments, 0, 3);
    [$i1, $i2, $i3] = $e->installments->all();
    $i1->update(['due_date' => '2026-12-10']); // overdue
    $i2->update(['due_date' => '2026-12-22']); // due in 3 days
    $i3->update(['due_date' => '2026-12-23']); // 4 days → not yet
    $dropped = $this->enroll->handle(Student::factory()->create(), $this->a['group'], PaymentPlan::Full);
    app(DropEnrollment::class)->handle($dropped);

    $ids = Installment::needsReminder()->pluck('id')->all();
    expect($ids)->toContain($i1->id, $i2->id, $this->a['enrollment']->installments[0]->id)
        ->not->toContain($i3->id, $dropped->installments[0]->id)
        ->and($i1->state())->toBe(InstallmentState::Overdue)
        ->and($i2->state())->toBe(InstallmentState::DueSoon)
        ->and($i3->state())->toBe(InstallmentState::Upcoming);
});

it('builds an Arabic wa.me reminder with the amount and due date', function () {
    $i = $this->a['enrollment']->installments[0];
    $link = app(InstallmentReminder::class)->link($i);
    $phone = '970'.substr($this->a['student']->phone, 1);
    expect($link)->toStartWith('https://wa.me/'.$phone.'?text=')
        ->and(rawurldecode($link))->toContain('600.00 ₪')->toContain('2026/12/19')->toContain('دورة الاختبار');
});

it('regenerates sessions safely when the schedule changes', function () {
    $group = $this->a['group'];
    $before = $group->sessions()->count();
    $group->update(['days' => [6]]); // Saturdays only
    $n = app(GenerateSessions::class)->handle($group);
    expect($n)->toBeLessThan($before)
        ->and($group->sessions()->pluck('number')->all())->toBe(range(1, $n));
    $dates = $group->sessions()->get()->map(fn ($s) => $s->date->isoWeekday())->unique()->values()->all();
    expect($dates)->toBe([6]);
});
