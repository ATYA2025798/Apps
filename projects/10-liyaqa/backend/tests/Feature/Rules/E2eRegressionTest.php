<?php

/*
 * Regressions found by the end-to-end cycle run (docs/E2E_REPORT.ar.md).
 */

use App\Actions\Bookings\BookSession;
use App\Actions\Bookings\MarkNoShows;
use App\Actions\Classes\GenerateSessions;
use App\Actions\Classes\RescheduleSessions;
use App\Actions\Subscriptions\FreezeSubscription;
use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Filament\Resources\GymClasses\Pages\ManageGymClasses;
use App\Models\ClassSession;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

it('releases bookings on frozen days with their credit refunded, keeps the others', function () {
    $section = Section::factory()->create();
    $m = Member::factory()->create(['section_id' => $section->id]);
    $sub = subscribe($m, Plan::factory()->limited(2)->create(['max_freeze_days' => 5]));
    $inFreeze = sessionIn($section, '2026-12-20 18:00');
    $after = sessionIn($section, '2026-12-23 18:00');
    $b1 = app(BookSession::class)->handle($m, $inFreeze, (string) Str::uuid())[0];
    $b2 = app(BookSession::class)->handle($m, $after, (string) Str::uuid())[0];
    expect($sub->credits()['remaining'])->toBe(0);

    app(FreezeSubscription::class)->handle($sub, '2026-12-20', '2026-12-21', 'سفر');

    expect($b1->refresh()->status)->toBe(BookingStatus::Cancelled)->and($b1->credit_refunded)->toBeTrue()
        ->and($b2->refresh()->status)->toBe(BookingStatus::Booked)
        ->and($sub->refresh()->credits()['remaining'])->toBe(1);

    // The no-show job no longer burns a credit for a day the member could not come.
    travelToLocal('2026-12-20 18:30');
    app(MarkNoShows::class)->handle();
    expect($b1->refresh()->status)->toBe(BookingStatus::Cancelled);
});

it('moves upcoming sessions when a class time is edited instead of duplicating them', function () {
    $this->actingAs(admin());
    $class = GymClass::factory()->create(['weekday' => 0, 'start_time' => '18:00', 'capacity' => 2]); // Sunday
    app(GenerateSessions::class)->handle(14, null, $class);
    $m = Member::factory()->create(['section_id' => $class->section_id]);
    subscribe($m);
    $first = $class->sessions()->orderBy('starts_at')->first();
    $booking = app(BookSession::class)->handle($m, $first, (string) Str::uuid())[0];

    Livewire::test(ManageGymClasses::class)
        ->callTableAction('edit', $class, data: ['start_time' => '19:30', 'capacity' => 3])
        ->assertHasNoTableActionErrors();

    $sessions = ClassSession::query()->where('gym_class_id', $class->id)->orderBy('starts_at')->get();
    expect($sessions)->toHaveCount(2)
        ->and($sessions->map(fn ($s) => CarbonImmutable::parse($s->starts_at)->setTimezone('Asia/Gaza')->format('Y-m-d H:i'))->all())
        ->toBe(['2026-12-20 19:30', '2026-12-27 19:30'])
        ->and($sessions->pluck('capacity')->unique()->all())->toBe([3])
        ->and($booking->refresh()->class_session_id)->toBe($first->id);
});

it('drops unbooked sessions of the old weekday and keeps booked ones', function () {
    $class = GymClass::factory()->create(['weekday' => 0, 'start_time' => '18:00']);
    app(GenerateSessions::class)->handle(14, null, $class);
    $m = Member::factory()->create(['section_id' => $class->section_id]);
    subscribe($m);
    $booked = $class->sessions()->orderBy('starts_at')->first();
    app(BookSession::class)->handle($m, $booked, (string) Str::uuid());

    $class->update(['weekday' => 1]);
    app(RescheduleSessions::class)->handle($class);
    app(GenerateSessions::class)->handle(14, null, $class);

    $sunday = ClassSession::query()->where('gym_class_id', $class->id)->get()
        ->filter(fn ($s) => CarbonImmutable::parse($s->starts_at)->setTimezone('Asia/Gaza')->dayOfWeek === 0);
    expect($sunday->pluck('id')->all())->toBe([$booked->id]);
});

it('answers a wrong-role API call in Arabic', function () {
    Sanctum::actingAs(userWithRole(Role::Member));
    $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/reception/check-ins/batch', ['items' => []])
        ->assertForbidden()->assertJsonPath('message', 'غير مسموح لك بهذا الإجراء.');
});

it('removes an unbooked duplicate when the time is changed back', function () {
    $class = GymClass::factory()->create(['weekday' => 0, 'start_time' => '18:00']);
    $first = ClassSession::create(['gym_class_id' => $class->id, 'starts_at' => CarbonImmutable::parse('2026-12-20 18:00', 'Asia/Gaza')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-20 19:00', 'Asia/Gaza')->utc(), 'capacity' => 10]);
    $dup = ClassSession::create(['gym_class_id' => $class->id, 'starts_at' => CarbonImmutable::parse('2026-12-20 19:30', 'Asia/Gaza')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-20 20:30', 'Asia/Gaza')->utc(), 'capacity' => 10]);

    app(RescheduleSessions::class)->handle($class);

    expect(ClassSession::query()->where('gym_class_id', $class->id)->pluck('id')->all())->toBe([$first->id]);
});

it('does not write expected rule refusals to the error log', function () {
    Log::spy();
    $u = memberUser();
    Sanctum::actingAs($u);
    // No subscription → the booking is refused with 422 (an answer to the user, not a server error).
    $this->postJson('/api/v1/bookings', ['class_session_id' => sessionIn($u->member->section)->id, 'client_uuid' => (string) Str::uuid()])
        ->assertStatus(422);
    Log::shouldNotHaveReceived('error');
});
