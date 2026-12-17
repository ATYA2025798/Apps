<?php

use App\Actions\Bookings\BookSession;
use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\MarkAttendance;
use App\Actions\Bookings\MarkNoShows;
use App\Actions\Classes\GenerateSessions;
use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ClassSession;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Section;
use Illuminate\Support\Str;

$book = fn (Member $m, ClassSession $s, ?string $uuid = null) => app(BookSession::class)->handle($m, $s, $uuid ?? (string) Str::uuid())[0];

function bookable(?Plan $plan = null, ?Section $section = null): Member
{
    $m = Member::factory()->create(['section_id' => ($section ?? Section::factory()->create())->id]);
    subscribe($m, $plan);

    return $m;
}

it('never exceeds capacity', function () use ($book) {
    $section = Section::factory()->create();
    $s = sessionIn($section, capacity: 2);
    $book(bookable(null, $section), $s);
    $book(bookable(null, $section), $s);
    expect(fn () => $book(bookable(null, $section), $s))->toThrow(BusinessRuleException::class, __('liyaqa.errors.session_full'));
});

it('consumes class credits of a limited plan and refuses when none are left', function () use ($book) {
    $section = Section::factory()->create();
    $m = bookable(Plan::factory()->limited(2)->create(), $section);
    $book($m, sessionIn($section, '2026-12-20 18:00'));
    $book($m, sessionIn($section, '2026-12-21 18:00'));
    expect($m->subscriptionOn()->credits())->toBe(['limit' => 2, 'used' => 2, 'remaining' => 0])
        ->and(fn () => $book($m, sessionIn($section, '2026-12-22 18:00')))->toThrow(BusinessRuleException::class);
});

it('refunds the credit when cancelled at least 2 hours before, not after', function () use ($book) {
    $section = Section::factory()->create();
    $m = bookable(Plan::factory()->limited(5)->create(), $section);
    $early = $book($m, sessionIn($section, '2026-12-19 12:00')); // now 10:00 → exactly 2h before
    $late = $book($m, sessionIn($section, '2026-12-19 11:30'));  // 1.5h before
    app(CancelBooking::class)->handle($early);
    app(CancelBooking::class)->handle($late);
    expect($early->refresh()->credit_refunded)->toBeTrue()->and($late->refresh()->credit_refunded)->toBeFalse()
        ->and($m->subscriptionOn()->creditsUsed())->toBe(1);
});

it('cannot cancel after the session started; cancelling twice is a no-op', function () use ($book) {
    $section = Section::factory()->create();
    $m = bookable(null, $section);
    $b = $book($m, sessionIn($section, '2026-12-19 11:00'));
    app(CancelBooking::class)->handle($b);
    expect(app(CancelBooking::class)->handle($b->refresh())->status)->toBe(BookingStatus::Cancelled);
    $b2 = $book($m, sessionIn($section, '2026-12-19 10:30'));
    travelToLocal('2026-12-19 10:31');
    expect(fn () => app(CancelBooking::class)->handle($b2))->toThrow(BusinessRuleException::class);
});

it('re-booking after a late cancellation reuses the consumed credit', function () use ($book) {
    $section = Section::factory()->create();
    $m = bookable(Plan::factory()->limited(1)->create(), $section);
    $s = sessionIn($section, '2026-12-19 11:00');
    $b = $book($m, $s);
    app(CancelBooking::class)->handle($b); // late → no refund
    $again = $book($m, $s);
    expect($again->id)->toBe($b->id)->and($again->status)->toBe(BookingStatus::Booked)->and($m->subscriptionOn()->creditsUsed())->toBe(1);
});

it('requires a usable subscription on the class day and the member section', function () use ($book) {
    $men = Section::factory()->create();
    $women = Section::factory()->women()->create();
    $mixed = Section::factory()->mixed()->create();
    $m = Member::factory()->create(['section_id' => $men->id]);
    subscribe($m, Plan::factory()->create(['max_freeze_days' => 10]), -5, 2); // ends 2026-12-21
    expect(fn () => $book($m, sessionIn($men, '2026-12-23 18:00')))->toThrow(BusinessRuleException::class) // after end
        ->and(fn () => $book($m, sessionIn($women)))->toThrow(BusinessRuleException::class);
    expect($book($m, sessionIn($mixed))->status)->toBe(BookingStatus::Booked);

    $m->subscriptionOn()->freezes()->create(['from_date' => '2026-12-21', 'to_date' => '2026-12-21', 'days' => 1, 'reason' => 'x']);
    expect(fn () => $book($m, sessionIn($men, '2026-12-21 18:00')))->toThrow(BusinessRuleException::class, __('liyaqa.errors.frozen_on_class_day'));
});

it('refuses started, cancelled and duplicate bookings; same client_uuid is idempotent', function () use ($book) {
    $section = Section::factory()->create();
    $m = bookable(null, $section);
    expect(fn () => $book($m, sessionIn($section, '2026-12-19 09:00')))->toThrow(BusinessRuleException::class);
    $cancelled = sessionIn($section);
    $cancelled->update(['is_cancelled' => true]);
    expect(fn () => $book($m, $cancelled))->toThrow(BusinessRuleException::class);
    $s = sessionIn($section, '2026-12-22 18:00');
    $uuid = (string) Str::uuid();
    [$a, $c1] = app(BookSession::class)->handle($m, $s, $uuid);
    [$b, $c2] = app(BookSession::class)->handle($m, $s, $uuid);
    expect($c1)->toBeTrue()->and($c2)->toBeFalse()->and($a->id)->toBe($b->id)
        ->and(fn () => $book($m, $s))->toThrow(BusinessRuleException::class, __('liyaqa.errors.already_booked'));
});

it('marks booked as no_show once the session started; the trainer can mark attended', function () use ($book) {
    $section = Section::factory()->create();
    $t = trainerUser();
    $s = sessionIn($section, '2026-12-19 10:30', trainer: $t->trainer);
    $a = $book(bookable(null, $section), $s);
    $b = $book(bookable(null, $section), $s);
    travelToLocal('2026-12-19 10:45');
    expect(app(MarkNoShows::class)->handle())->toBe(2);
    app(MarkAttendance::class)->handle($s, $t, [['booking_id' => $a->id, 'attended' => true]]);
    expect($a->refresh()->status)->toBe(BookingStatus::Attended)->and($b->refresh()->status)->toBe(BookingStatus::NoShow);

    $other = trainerUser();
    expect(fn () => app(MarkAttendance::class)->handle($s, $other, [['booking_id' => $a->id, 'attended' => false]]))->toThrow(BusinessRuleException::class);
    travelToLocal('2026-12-20 09:00');
    expect(fn () => app(MarkAttendance::class)->handle($s, $t, [['booking_id' => $a->id, 'attended' => false]]))->toThrow(BusinessRuleException::class);
});

it('generates dated sessions from weekly classes idempotently in Gaza time', function () {
    $class = GymClass::factory()->create(['weekday' => 6, 'start_time' => '18:00']); // Saturday
    expect(app(GenerateSessions::class)->handle(14))->toBe(2)->and(app(GenerateSessions::class)->handle(14))->toBe(0);
    $first = ClassSession::orderBy('starts_at')->first();
    expect($first->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-12-19 16:00')->and($first->capacity)->toBe($class->capacity);
});
