<?php

use App\Actions\Booking\CancelAppointment;
use App\Actions\Queue\AddWalkIn;
use App\Actions\Queue\CallNext;
use App\Actions\Queue\SkipStaleCalls;
use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Appointments\Pages\ManageAppointments;
use App\Filament\Resources\Doctors\Pages\ViewDoctor;
use App\Filament\Resources\Doctors\RelationManagers\ExceptionsRelationManager;
use App\Models\Appointment;
use App\Models\Patient;
use App\Support\Reminder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/** A crowded day lived as the receptionist, the doctor and the patient (2026-12-22). */
beforeEach(function () {
    $this->s = clinicSetup(['avg_visit_minutes' => 10, 'walk_in_every' => 2, 'phone' => '0820000000']);
    $this->doctor = $this->s['doctor']->load('clinic');
});

it('lets a mother book two children on one phone, and the doctor sees each child\'s name', function () {
    $a = book($this->doctor, '09:00', over: ['phone' => '0597000001', 'name' => 'أحمد']);
    $b = book($this->doctor, '09:15', over: ['phone' => '0597000001', 'name' => 'ليلى']);
    expect($b->patient_id)->toBe($a->patient_id)->and(Reminder::text($b))->toContain('ليلى')->not->toContain('أحمد');
    checkIn($a, '08:50');
    checkIn($b, '08:51');
    $this->actingAs($this->s['doctorUser'])->getJson('/api/v1/doctor/queue')->assertOk()
        ->assertJsonPath('waiting.0.patient_name', 'أحمد')->assertJsonPath('waiting.1.patient_name', 'ليلى');
});

it('stops one phone from filling the doctor\'s day from the public page, but not reception', function () {
    $web = fn (string $time, string $name, string $phone = '0597000005') => $this->from('/book/'.$this->doctor->clinic->slug)
        ->post('/book/'.$this->doctor->clinic->slug, ['doctor_id' => $this->doctor->id, 'date' => '2026-12-19', 'time' => $time, 'name' => $name, 'phone' => $phone]);
    foreach (['09:00' => 'طفل أول', '09:15' => 'طفل ثان', '09:30' => 'طفل ثالث', '09:45' => 'طفل رابع'] as $time => $name) {
        $web($time, $name)->assertSessionHasNoErrors();
    }
    $refused = ['phone' => __('eyadati.errors.phone_day_limit', ['max' => 4])];
    $web('10:00', 'طفل خامس')->assertSessionHasErrors($refused);
    $web('10:00', 'طفل خامس', '+970597000005')->assertSessionHasErrors($refused); // same phone, typed another way
    expect(Appointment::query()->count())->toBe(4);

    book($this->doctor, '10:00', over: ['phone' => '0597000005', 'name' => 'طفل خامس']); // reception
    $web('10:15', 'طفل سادس')->assertSessionHasErrors($refused);

    Appointment::query()->whereIn('time', ['09:00', '09:15'])->get()->each(fn (Appointment $a) => app(CancelAppointment::class)->handle($a, 'web'));
    $web('10:15', 'طفل سادس')->assertSessionHasNoErrors();
    expect(Appointment::query()->active()->count())->toBe(4);
});

it('replaces the placeholder name once the real one is known', function () {
    app(AddWalkIn::class)->handle($this->doctor, ['phone' => '0597000009']);
    expect(book($this->doctor, '09:00', '2026-12-20', ['phone' => '0597000009', 'name' => 'محمود'])->patient->name)->toBe('محمود');
});

it('gives one person one place: no second walk-in ticket, no walk-in for someone booked today', function () {
    $t = app(AddWalkIn::class)->handle($this->doctor, ['phone' => '0597000002', 'name' => 'سعيد']);
    expect(fn () => app(AddWalkIn::class)->handle($this->doctor, ['phone' => '0597000002', 'name' => 'سعيد']))
        ->toThrow(BusinessRuleException::class, __('eyadati.errors.already_in_queue', ['number' => $t->number]));
    app(AddWalkIn::class)->handle($this->doctor, ['phone' => '0597000002', 'name' => 'ابن سعيد']); // his child has his own place

    book($this->doctor, '10:00', over: ['phone' => '0597000003', 'name' => 'هدى']);
    expect(fn () => app(AddWalkIn::class)->handle($this->doctor, ['phone' => '0597000003', 'name' => 'هدى']))
        ->toThrow(BusinessRuleException::class, __('eyadati.errors.has_appointment', ['time' => '10:00']));
});

it('lets the doctor bring back a patient the timer skipped while he was already inside', function () {
    $t = checkIn(book($this->doctor, '09:00'), '08:50');
    at('09:00');
    app(CallNext::class)->handle($this->doctor);
    at('09:11');
    app(SkipStaleCalls::class)->handle();

    $this->actingAs($this->s['doctorUser']);
    $this->getJson('/api/v1/doctor/queue')->assertOk()->assertJsonPath('current_ticket', null)->assertJsonPath('skipped.0.id', $t->id);
    $this->postJson("/api/v1/doctor/queue/tickets/{$t->id}/restore")->assertOk()->assertJsonPath('waiting.0.id', $t->id)->assertJsonPath('skipped', []);
    expect($t->appointment->refresh()->status)->toBe(AppointmentStatus::CheckedIn);
});

it('takes walk-ins on a normally closed day that has special hours', function () {
    $this->doctor->schedules()->where('weekday', 'sat')->delete();
    $this->doctor->exceptions()->create(['date' => '2026-12-19', 'type' => 'custom_hours', 'starts_at' => '10:00', 'ends_at' => '12:00']);
    expect(app(AddWalkIn::class)->handle($this->doctor)->status)->toBe(TicketStatus::Waiting);
});

it('does not punish patients for the doctor\'s delay, and counts it in the wait', function () {
    $early = book($this->doctor, '09:00');
    $second = book($this->doctor, '10:00');
    $this->doctor->exceptions()->create(['date' => '2026-12-19', 'type' => 'delay', 'delay_minutes' => 60]);
    checkIn($second, '09:40');
    $t = checkIn($early, '09:45');
    $snap = QueueSnapshot::build($this->doctor);
    expect($snap->isLate($t))->toBeFalse()->and($snap->next()->id)->toBe($t->id)
        ->and($snap->etaMinutes($t))->toBe(15); // starts at 10:00
});

it('tells the patient when the doctor\'s day changed, in the app, on the link and in the WhatsApp text', function () {
    $user = $this->s['patient'];
    $a = book($this->doctor, '09:00', '2026-12-20', ['phone' => $user->phone]);
    Patient::query()->update(['user_id' => $user->id]);
    $this->doctor->exceptions()->create(['date' => '2026-12-20', 'type' => 'day_off']);
    $text = __('eyadati.notice.day_off', [], 'ar');
    $this->actingAs($user)->getJson('/api/v1/appointments', ['Accept-Language' => 'ar'])->assertOk()
        ->assertJsonPath('data.0.notice', $text)->assertJsonPath('data.0.clinic.phone', '0820000000');
    $this->get('/b/'.$a->code)->assertOk()->assertSee($a->scheduleNotice())->assertSee('tel:0820000000', false);
    expect(Reminder::text($a->refresh()))->toContain($text);
});

it('warns reception about people already booked when a day off is added', function () {
    book($this->doctor, '09:00', '2026-12-20');
    book($this->doctor, '09:15', '2026-12-20');
    $this->actingAs($this->s['reception']);
    Livewire::test(ExceptionsRelationManager::class, ['ownerRecord' => $this->doctor, 'pageClass' => ViewDoctor::class])
        ->callAction(TestAction::make('create')->table(), ['date' => '2026-12-20', 'type' => 'day_off'])
        ->assertNotified(trans_choice('admin.exception.affected', 2, ['date' => '2026-12-20']));
});

it('offers reception to tell the patient after a cancellation', function () {
    $a = book($this->doctor, '09:00', over: ['name' => 'رنا']);
    $this->actingAs($this->s['reception']);
    Livewire::test(ManageAppointments::class)->callAction(TestAction::make('cancel')->table($a))
        ->assertNotified(__('admin.actions.cancelled', ['name' => 'رنا']));
    expect(Reminder::cancelledUrl($a))->toStartWith('https://wa.me/970')->toContain(rawurlencode('/book/'));
});

it('tells a skipped patient on the link to go to reception', function () {
    $a = book($this->doctor, '09:00');
    checkIn($a, '08:50')->update(['status' => TicketStatus::Skipped, 'skipped_at' => now()]);
    $this->get('/b/'.$a->code)->assertOk()->assertSee(__('eyadati.public.skipped'));
});
