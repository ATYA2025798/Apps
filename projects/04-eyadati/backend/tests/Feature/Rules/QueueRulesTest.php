<?php

use App\Actions\Queue\AddWalkIn;
use App\Actions\Queue\CallNext;
use App\Actions\Queue\SkipStaleCalls;
use App\Actions\Queue\TicketTransition;
use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentStatus;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Events\QueueChanged;
use App\Exceptions\BusinessRuleException;
use App\Models\Patient;
use App\Models\QueueTicket;
use App\Notifications\TurnApproaching;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->s = clinicSetup(['walk_in_every' => 2, 'avg_visit_minutes' => 10]);
    $this->doctor = $this->s['doctor']->load('clinic');
});

function numbers(array $tickets): array
{
    return array_map(fn ($t) => $t->number, $tickets);
}

it('gives daily ticket numbers per doctor starting at 1 on check-in', function () {
    $a = book($this->doctor, '09:00');
    $t1 = checkIn($a, '08:50');
    $t2 = app(AddWalkIn::class)->handle($this->doctor);
    expect($t1->number)->toBe(1)->and($t1->kind)->toBe(TicketKind::Appointment)
        ->and($t2->number)->toBe(2)->and($t2->kind)->toBe(TicketKind::WalkIn)
        ->and($a->refresh()->status)->toBe(AppointmentStatus::CheckedIn);
});

it('check-in is idempotent and refused for other days', function () {
    $a = book($this->doctor, '09:00');
    expect(checkIn($a, '08:50')->id)->toBe(checkIn($a->refresh())->id);
    $tomorrow = book($this->doctor, '09:00', '2026-12-20');
    expect(fn () => checkIn($tomorrow))->toThrow(BusinessRuleException::class, __('eyadati.errors.not_today'));
});

// Acceptance criterion §8: merge of appointments + walk-ins + lateness, end to end through the real queue.
it('merges appointments and walk-ins in one queue (every N=2 appointments one walk-in)', function () {
    at('08:30');
    $w1 = app(AddWalkIn::class)->handle($this->doctor);           // #1 walk-in, first to arrive
    $a1 = checkIn(book($this->doctor, '09:00'), '08:40');          // #2
    $a2 = checkIn(book($this->doctor, '09:15'), '08:41');          // #3
    $a3 = checkIn(book($this->doctor, '09:30'), '08:42');          // #4
    at('08:55');
    $snap = QueueSnapshot::build($this->doctor);
    // 08:55, 10-minute visits: the 09:00 appointment is due → #2 first. Its visit ends ~09:05–09:15 and the
    // next appointment (09:15) is not due before then → the walk-in fills that gap; then the appointments.
    expect(numbers($snap->waiting))->toBe([2, 1, 3, 4])
        ->and($snap->aheadOf($w1))->toBe(1)
        ->and($snap->etaMinutes($w1))->toBe(10);

    // Dense bookings (no gaps): the 1-in-N rule decides — two appointments, then the walk-in.
    $this->doctor->clinic->update(['avg_visit_minutes' => 20]);
    expect(numbers(QueueSnapshot::build($this->doctor->refresh()->load('clinic'))->waiting))->toBe([2, 3, 1, 4]);
});

it('orders a late appointment holder as a walk-in', function () {
    at('08:30');
    $w = app(AddWalkIn::class)->handle($this->doctor);                 // #1
    $late = checkIn(book($this->doctor, '09:00'), '08:31');            // booked earlier…
    $late->update(['checked_in_at' => now()->setTime(9, 20)]);         // …but arrived 09:20 (20 min late)
    $on = checkIn(book($this->doctor, '09:30'), '09:20');              // #3 on time
    at('09:21');
    expect(numbers(QueueSnapshot::build($this->doctor)->waiting))->toBe([3, 1, 2]);
});

it('calls the next patient in merged order and finishes the current one', function () {
    Event::fake([QueueChanged::class]);
    $a = checkIn(book($this->doctor, '09:00'), '08:50');
    $b = checkIn(book($this->doctor, '09:15'), '08:51');
    at('09:00');

    $r = app(CallNext::class)->handle($this->doctor);
    expect($r['called']->id)->toBe($a->id)->and($r['finished'])->toBeNull()
        ->and($a->refresh()->status)->toBe(TicketStatus::Called);

    app(TicketTransition::class)->start($a);
    expect($a->refresh()->status)->toBe(TicketStatus::Serving)->and($a->appointment->status)->toBe(AppointmentStatus::InProgress);

    at('09:12');
    $r = app(CallNext::class)->handle($this->doctor);
    expect($r['finished']->id)->toBe($a->id)->and($a->refresh()->status)->toBe(TicketStatus::Done)
        ->and($a->appointment->status)->toBe(AppointmentStatus::Done)
        ->and($r['called']->id)->toBe($b->id);

    Event::assertDispatched(QueueChanged::class, fn (QueueChanged $e) => $e->announce !== null && $e->announce['number'] === $b->number);
});

it('refuses "next" while a called patient has not come in', function () {
    checkIn(book($this->doctor, '09:00'), '08:50');
    checkIn(book($this->doctor, '09:15'), '08:51');
    at('09:00');
    app(CallNext::class)->handle($this->doctor);
    expect(fn () => app(CallNext::class)->handle($this->doctor))->toThrow(BusinessRuleException::class, __('eyadati.errors.already_called'));
});

it('skips a called patient after 10 minutes and can restore them to the front', function () {
    $a = checkIn(book($this->doctor, '09:00'), '08:50');
    $b = checkIn(book($this->doctor, '09:15'), '08:51');
    at('09:00');
    app(CallNext::class)->handle($this->doctor);

    at('09:09');
    expect(app(SkipStaleCalls::class)->handle())->toBe(0);
    at('09:10');
    expect(app(SkipStaleCalls::class)->handle())->toBe(1)
        ->and($a->refresh()->status)->toBe(TicketStatus::Skipped)
        ->and($a->appointment->status)->toBe(AppointmentStatus::NoShow);

    app(TicketTransition::class)->restore($a);
    expect($a->refresh()->status)->toBe(TicketStatus::Waiting)->and($a->appointment->status)->toBe(AppointmentStatus::CheckedIn)
        ->and(QueueSnapshot::build($this->doctor)->next()->id)->toBe($a->id);
});

it('recall re-announces and resets the no-show timer', function () {
    $a = checkIn(book($this->doctor, '09:00'), '08:50');
    at('09:00');
    app(CallNext::class)->handle($this->doctor);
    at('09:08');
    app(TicketTransition::class)->recall($a);
    at('09:15');
    expect(app(SkipStaleCalls::class)->handle())->toBe(0)->and($a->refresh()->recalls)->toBe(1);
});

it('promote moves a waiting ticket to the front', function () {
    $a = checkIn(book($this->doctor, '09:00'), '08:50');
    $w = app(AddWalkIn::class)->handle($this->doctor);
    at('08:55');
    app(TicketTransition::class)->promote($w);
    expect(QueueSnapshot::build($this->doctor)->next()->id)->toBe($w->id);
});

it('rejects invalid transitions', function () {
    $a = checkIn(book($this->doctor, '09:00'), '08:50');
    expect(fn () => app(TicketTransition::class)->start($a))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(TicketTransition::class)->restore($a))->toThrow(BusinessRuleException::class);
});

it('enforces the walk-in capacity and refuses walk-ins on a day off', function () {
    $this->doctor->schedules()->update(['walk_in_capacity' => 1]);
    app(AddWalkIn::class)->handle($this->doctor);
    expect(fn () => app(AddWalkIn::class)->handle($this->doctor))->toThrow(BusinessRuleException::class, __('eyadati.errors.walk_in_full', ['capacity' => 1]));

    $this->doctor->exceptions()->create(['date' => '2026-12-19', 'type' => 'day_off']);
    $this->doctor->schedules()->update(['walk_in_capacity' => 5]);
    expect(fn () => app(AddWalkIn::class)->handle($this->doctor))->toThrow(BusinessRuleException::class, __('eyadati.errors.doctor_not_working'));
});

it('creates or reuses a patient for a walk-in with a phone', function () {
    $t = app(AddWalkIn::class)->handle($this->doctor, ['name' => 'زائر', 'phone' => '0596666666']);
    expect($t->patient->name)->toBe('زائر')->and(Patient::query()->where('phone', '0596666666')->count())->toBe(1);
});

it('estimates with the average of the last 10 real visits', function () {
    // 10 finished visits of 20 minutes each on a previous day
    for ($i = 1; $i <= 10; $i++) {
        QueueTicket::query()->create([
            'clinic_id' => $this->doctor->clinic_id, 'doctor_id' => $this->doctor->id, 'date' => '2026-12-18', 'number' => $i,
            'kind' => 'walk_in', 'status' => 'done', 'checked_in_at' => now()->subDay(),
            'served_at' => now()->subDay()->addMinutes($i * 30), 'done_at' => now()->subDay()->addMinutes($i * 30 + 20),
        ]);
    }
    $a = checkIn(book($this->doctor, '09:00'), '08:50');
    $b = checkIn(book($this->doctor, '09:15'), '08:51');
    $snap = QueueSnapshot::build($this->doctor);
    expect($snap->avgVisitMinutes)->toBe(20)->and($snap->etaMinutes($b))->toBe(20)->and($snap->etaMinutes($a))->toBe(0);
});

it('notifies a patient (app user) once when 3 or fewer are before them', function () {
    Notification::fake();
    $user = $this->s['patient'];
    $tickets = [];
    foreach (['09:00', '09:15', '09:30', '09:45', '10:00'] as $i => $time) {
        $over = $i === 4 ? ['phone' => $user->phone] : [];
        $tickets[] = checkIn(book($this->doctor, $time, over: $over), '08:50');
    }
    Patient::query()->where('phone', $user->phone)->update(['user_id' => $user->id]);
    Notification::assertNothingSent(); // 4 before

    at('09:00');
    app(CallNext::class)->handle($this->doctor); // #1 called (counts as one) + 3 waiting = 4 before #5
    Notification::assertNothingSent();

    app(TicketTransition::class)->start($tickets[0]);
    app(CallNext::class)->handle($this->doctor); // #1 done, #2 called + 2 waiting = 3 before #5
    Notification::assertSentTo($user, TurnApproaching::class, fn (TurnApproaching $n) => $n->ahead === 3);

    app(TicketTransition::class)->start($tickets[1]);
    app(CallNext::class)->handle($this->doctor);
    Notification::assertSentToTimes($user, TurnApproaching::class, 1);
});
