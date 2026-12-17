<?php

use App\Actions\Queue\CallNext;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;

beforeEach(fn () => $this->s = clinicSetup());

it('shows the public booking page without login', function () {
    $this->get('/book/'.$this->s['clinic']->slug)->assertOk()->assertSee('د. اختبار')->assertSee('dir="rtl"', false);
    $this->get('/book/unknown-clinic')->assertNotFound();
});

// E2E 2026-12-17: a honeypot at left:-9999px made the RTL page ~10000px wide on phones (horizontal scroll, slots off-screen).
it('hides the booking honeypot without pushing the RTL page sideways', function () {
    $this->get('/book/'.$this->s['clinic']->slug)->assertOk()
        ->assertSee('name="website"', false)->assertDontSee('-9999px', false)->assertSee('clip-path:inset(50%)', false);
});

it('returns only free slots for the public page', function () {
    book($this->s['doctor'], '09:00');
    $r = $this->getJson('/book/'.$this->s['clinic']->slug.'/slots?doctor='.$this->s['doctor']->id.'&date=2026-12-19')->assertOk();
    expect(array_column($r->json('data'), 'time'))->not->toContain('09:00')->toHaveCount(15);
});

it('books from the web without an account and redirects to the tracking page', function () {
    $r = $this->post('/book/'.$this->s['clinic']->slug, [
        'doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-19', 'time' => '09:30', 'name' => 'زائر الويب', 'phone' => '0591122334',
    ]);
    $a = Appointment::query()->sole();
    $r->assertRedirect('/b/'.$a->code);
    expect($a->source->value)->toBe('web')->and($a->patient->name)->toBe('زائر الويب');
    $this->get('/b/'.$a->code)->assertOk()->assertSee('09:30')->assertSee(__('eyadati.public.cancel'));
});

it('shows a friendly error when the slot was just taken, and rejects bots and bad phones', function () {
    book($this->s['doctor'], '09:30');
    $base = ['doctor_id' => $this->s['doctor']->id, 'date' => '2026-12-19', 'time' => '09:30', 'name' => 'زائر', 'phone' => '0591122335'];
    $this->post('/book/'.$this->s['clinic']->slug, $base)->assertSessionHasErrors('time');
    $this->post('/book/'.$this->s['clinic']->slug, ['time' => '10:00', 'phone' => '123'] + $base)->assertSessionHasErrors('phone');
    $this->post('/book/'.$this->s['clinic']->slug, ['time' => '10:00', 'website' => 'spam'] + $base)->assertSessionHasErrors('website');
    expect(Appointment::query()->count())->toBe(1);
});

it('tracks the live turn on the booking link and lets the patient cancel', function () {
    $first = book($this->s['doctor'], '09:00');
    $mine = book($this->s['doctor'], '09:15');
    checkIn($first, '08:50');
    checkIn($mine, '08:51');
    at('09:00');
    app(CallNext::class)->handle($this->s['doctor']->load('clinic'));
    $this->get('/b/'.$mine->code)->assertOk()->assertSee(__('eyadati.public.your_number'))->assertSee(__('eyadati.public.now_serving'));

    $later = book($this->s['doctor'], '12:00');
    $this->post('/b/'.$later->code.'/cancel')->assertRedirect('/b/'.$later->code);
    expect($later->refresh()->status)->toBe(AppointmentStatus::Cancelled);
    $this->post('/b/'.$mine->code.'/cancel')->assertSessionHasErrors('appointment');
});

it('never shows patient names on public pages', function () {
    $a = book($this->s['doctor'], '09:00', over: ['name' => 'اسم سري جداً']);
    checkIn($a, '08:50');
    $key = $this->s['clinic']->display_key;
    $this->get('/display/'.$this->s['clinic']->slug.'?key='.$key)->assertOk()->assertDontSee('اسم سري جداً');
    $this->getJson('/display/'.$this->s['clinic']->slug.'/state?key='.$key)->assertOk()->assertDontSee('اسم سري جداً');
    $this->get('/b/'.$a->code)->assertOk()->assertDontSee('اسم سري جداً');
});

it('protects the TV display with its key', function () {
    $this->get('/display/'.$this->s['clinic']->slug)->assertNotFound();
    $this->get('/display/'.$this->s['clinic']->slug.'?key=wrong')->assertNotFound();
    $this->getJson('/display/'.$this->s['clinic']->slug.'/state?key=wrong')->assertNotFound();
});
