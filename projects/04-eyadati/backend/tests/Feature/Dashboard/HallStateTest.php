<?php

use App\Actions\Queue\CallNext;
use App\Actions\Queue\TicketTransition;
use App\Filament\Widgets\WaitingHall;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Queries\HallState;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = clinicSetup();
    $this->a = book($this->s['doctor'], '09:00', over: ['name' => 'اسم لا يظهر']);
    $this->b = book($this->s['doctor'], '09:15');
    checkIn($this->a, '08:50');
    checkIn($this->b, '08:51');
    at('09:00');
});

it('shows the number being called, then inside, and seats the rest in serving order', function () {
    [$door] = HallState::for($this->s['admin']);
    expect($door)->toMatchArray(['number' => null, 'status' => null, 'waiting' => [1, 2]])->and($door['eta'])->toBeGreaterThan(0);

    $called = app(CallNext::class)->handle($this->s['doctor']->load('clinic'))['called'];
    [$door] = HallState::for($this->s['admin']);
    expect($door)->toMatchArray(['number' => 1, 'status' => 'called', 'waiting' => [2]]);

    app(TicketTransition::class)->start($called);
    expect(HallState::for($this->s['admin'])[0]['status'])->toBe('serving');
});

it('leaves out other clinics and never carries patient names', function () {
    Doctor::factory()->create(['clinic_id' => Clinic::factory()->create()->id]);
    expect(HallState::for($this->s['admin']))->toHaveCount(1);
    $this->actingAs($this->s['admin']);
    Livewire::test(WaitingHall::class)->assertOk()->assertDontSee('اسم لا يظهر')->assertSee('شخصان ينتظران');
});
