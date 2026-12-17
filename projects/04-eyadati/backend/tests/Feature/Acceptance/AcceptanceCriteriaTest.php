<?php

/*
 * docs/specs/04-eyadati.md §8 — one test per acceptance criterion (details in Rules/*, Unit/QueueOrderTest).
 */

use App\Actions\Booking\BookAppointment;
use App\Actions\Queue\AddWalkIn;
use App\Actions\Queue\CallNext;
use App\Domain\Booking\SlotFinder;
use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentSource;
use App\Events\QueueChanged;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Support\Facades\Event;

beforeEach(fn () => $this->s = clinicSetup(['walk_in_every' => 2, 'avg_visit_minutes' => 20]));

it('AC1: the merge algorithm combines appointments, walk-ins and late arrivals', function () {
    $d = $this->s['doctor']->load('clinic');
    at('08:30');
    $a930 = book($d, '09:30');
    $a945 = book($d, '09:45');
    $a1000 = book($d, '10:00');
    $a900 = book($d, '09:00');
    app(AddWalkIn::class)->handle($d);   // #1 walk-in, arrived 08:30
    checkIn($a930, '09:00');             // #2
    checkIn($a945, '09:05');             // #3
    checkIn($a1000, '09:10');            // #4
    checkIn($a900, '09:20');             // #5 — 20 min after its 09:00 slot (> 15 min grace) → ordered as a walk-in
    at('09:21');
    // 20-min visits leave no gaps: 2 appointments, the walk-in, the next appointment, then the late arrival.
    expect(array_map(fn ($t) => $t->number, QueueSnapshot::build($d)->waiting))->toBe([2, 3, 1, 4, 5]);
});

it('AC2: no double booking for the same slot (lock + unique index + race test)', function () {
    book($this->s['doctor'], '09:00');
    expect(fn () => book($this->s['doctor'], '09:00', over: ['phone' => '0590202020']))->toThrow(BusinessRuleException::class);

    $finder = Mockery::mock(SlotFinder::class)->makePartial();
    $finder->shouldReceive('isAvailable')->andReturn(true); // the competing request saw the slot as free
    app()->instance(SlotFinder::class, $finder);
    expect(fn () => app(BookAppointment::class)->handle(['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-19', 'time' => '09:00', 'phone' => '0590303030'], AppointmentSource::App))
        ->toThrow(BusinessRuleException::class, __('eyadati.errors.slot_taken'));
    expect(Appointment::query()->where('time', '09:00')->count())->toBe(1);
});

it('AC3: the display updates live over Reverb and keeps working by polling', function () {
    Event::fake([QueueChanged::class]);
    $d = $this->s['doctor']->load('clinic');
    checkIn(book($d, '09:00'), '08:50');
    at('09:00');
    app(CallNext::class)->handle($d);

    // live: the change is broadcast on queue.{doctor}.{date} and the clinic display channel, with the spoken text
    Event::assertDispatched(QueueChanged::class, function (QueueChanged $e) use ($d) {
        $channels = array_map(fn (Channel $c) => $c->name, $e->broadcastOn());

        return $e->announce !== null
            && $channels === ["queue.{$d->id}.2026-12-19", "clinic.{$d->clinic_id}.display"]
            && $e->broadcastAs() === 'queue.changed'
            && $e->announce['text'] === 'الرقم 1 إلى عيادة د. اختبار'
            && $e->broadcastWith()['snapshot']['current']['number'] === 1;
    });

    // polling fallback: the state endpoint returns the same snapshot (the page polls it every 15 s)
    $this->getJson('/display/'.$this->s['clinic']->slug.'/state?key='.$this->s['clinic']->display_key)->assertOk()
        ->assertJsonPath('doctors.0.current.number', 1)->assertJsonPath('doctors.0.current.status', 'called');
    $this->get('/display/'.$this->s['clinic']->slug.'?key='.$this->s['clinic']->display_key)->assertOk()
        ->assertSee('ar-SA')->assertSee('pusher:subscribe')->assertSee('15000');
});
