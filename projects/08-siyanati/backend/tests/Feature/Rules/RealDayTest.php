<?php

use App\Actions\Billing\IssueInvoice;
use App\Actions\Tickets\AddPart;
use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\SendQuote;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus as S;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Support\TicketActions;
use App\Queries\ShopStats;
use Livewire\Livewire;

/** A working day as the technician, the front desk and the customer (live test, 2026-12-22). */
beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'imei' => null]);
    $this->p = part(['sell_price' => 14500]);
    $this->move = fn ($t, S $to, $by = null) => app(ChangeStatus::class)->handle($t, $to, $by ?? $this->s['reception'])['ticket'];
    $this->bill = fn ($t, int $labor, ?int $pay = null) => app(IssueInvoice::class)->handle($t->refresh(), $labor, 0, $pay, PaymentMethod::Cash, $this->s['reception']);
});

it('lets the shop offer a lower price after the customer said no', function () {
    $t = ($this->move)(advance($this->t, S::WaitingApproval, $this->s['reception']), S::RejectedByCustomer);
    $t = ($this->move)($t, S::Diagnosing, $this->s['tech']);
    $t = app(SendQuote::class)->handle($t, [['description' => 'شاشة', 'qty' => 1, 'unit_price' => 20000]], $this->s['tech'])['ticket'];
    expect(($this->move)($t, S::Approved)->status)->toBe(S::Approved)
        ->and(TicketActions::suggestedLabor($t))->toBe(20000);
});

it('goes back for a new price when a second fault appears, and keeps what was already paid', function () {
    $t = advance($this->t, S::Repairing, $this->s['reception']);
    ($this->bill)($t, 25000, 25000);
    $t = ($this->move)($t, S::Diagnosing, $this->s['tech']);
    $t = app(SendQuote::class)->handle($t, [['description' => 'شاشة وبطارية', 'qty' => 1, 'unit_price' => 32000]], $this->s['tech'])['ticket'];
    ($this->move)($t, S::Approved);
    $inv = ($this->bill)($t, 32000);
    expect($inv->amount_paid)->toBe(25000)->and($inv->remaining)->toBe(7000)->and($inv->isPaid())->toBeFalse();
});

it('takes a "ready" device back to repair when it still fails at the counter', function () {
    $t = ($this->move)(advance($this->t, S::Ready, $this->s['reception']), S::Repairing);
    expect($t->status)->toBe(S::Repairing)->and($t->ready_at)->toBeNull();
});

it('recognises the warranty of a device that has no IMEI', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    ($this->bill)($t, 25000, 25000);
    $t = ($this->move)($t, S::Delivered);
    $again = intake(['customer_id' => $t->customer_id, 'device_id' => $t->device_id]);
    expect($again->warranty_claim_of)->toBe($t->warranty->id);
});

it('tells the customer to collect an unrepaired device and does not forget it on the shelf', function () {
    $r = app(ChangeStatus::class)->handle($this->t, S::CannotRepair, $this->s['tech']);
    expect(urldecode((string) $r['whatsapp']))->toContain('دون إصلاح')->toContain($this->t->tracking_token);
    $this->get('/s/'.$this->t->tracking_token)->assertOk()->assertSee('يمكنك استلام جهازك من المحل');

    $listed = fn () => app(ShopStats::class)->readyUncollectedQuery()->whereKey($this->t->id)->exists();
    expect($listed())->toBeFalse();
    $this->travel(8)->days();
    expect($listed())->toBeTrue()
        ->and($r['ticket']->refresh()->isOverdue())->toBeFalse()
        ->and((int) $r['ticket']->pickupSince()->diffInDays(now()))->toBe(8);
});

it('tells the customer when the promised date has passed', function () {
    $this->get('/s/'.$this->t->tracking_token)->assertDontSee('تجاوزنا الموعد');
    $this->travel(5)->days();
    $this->get('/s/'.$this->t->tracking_token)->assertSee('تجاوزنا الموعد');
});

it('keeps the approved price when the part is recorded after a payment', function (int $paid) {
    $t = advance($this->t, S::Approved, $this->s['reception']);   // approved: 250
    ($this->bill)($t, 25000, $paid);
    $line = app(AddPart::class)->handle($t->refresh(), $this->p->id, 1, $this->s['tech'])['line'];

    $inv = $t->refresh()->invoice;
    expect($inv->total)->toBe(25000)->and($inv->labor)->toBe(10500)->and($inv->parts_total)->toBe(14500)
        ->and($inv->remaining)->toBe(25000 - $paid)->and($this->p->fresh()->quantity)->toBe(4);

    app(AddPart::class)->remove($line);
    expect($t->refresh()->invoice->labor)->toBe(25000)->and($this->p->fresh()->quantity)->toBe(5);
})->with([10000, 25000]);

it('refunds the customer when the device cannot be repaired after he paid', function (int $paid) {
    $t = advance($this->t, S::Repairing, $this->s['reception']);
    ($this->bill)($t, 25000, $paid);
    $t = ($this->move)($t, S::CannotRepair);
    expect(TicketActions::suggestedLabor($t))->toBe(0);

    $this->actingAs($this->s['reception']);
    Livewire::test(ViewTicket::class, ['record' => $t->id])
        ->callAction('invoice', ['labor' => 20, 'discount' => 0])->assertHasNoActionErrors();
    $inv = $t->refresh()->invoice;
    $event = $t->events->last();
    expect($inv->amount_paid)->toBe(2000)->and($inv->collected())->toBe(2000)->and($inv->isPaid())->toBeTrue()
        ->and($event->is_public)->toBeFalse()->and($event->note)->toContain((string) (($paid - 2000) / 100))->and($event->user_id)->toBe($this->s['reception']->id);
})->with([10000, 25000]);

it('refuses a second ticket for a device that is already in the shop', function () {
    intake(['customer_id' => $this->t->customer_id, 'device_id' => $this->t->device_id]);
})->throws(BusinessRuleException::class, 'تذكرة مفتوحة');

it('refuses a deposit larger than the estimate (5000 typed instead of 50)', function () {
    intake(['estimate' => 10000, 'deposit' => 500000]);
})->throws(BusinessRuleException::class, 'العربون');

it('warns when the bill is above the approved price', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    expect(TicketActions::aboveApproved($t, 25000))->toBeNull()
        ->and(TicketActions::aboveApproved($t, 40000))->toContain('250 ₪')->toContain('400 ₪');
});

it('lets the front desk correct a wrong lock code without ever showing the old one', function () {
    $t = intake(['technician_id' => $this->s['tech']->id, 'lock_type' => 'pin', 'lock_code' => '1111']);
    $this->actingAs($this->s['reception']);
    $page = fn () => Livewire::test(EditTicket::class, ['record' => $t->id])->assertDontSee('1111')->assertFormFieldHidden('deposit');
    $page()->fillForm(['problem' => 'لا يشحن'])->call('save')->assertHasNoFormErrors();
    expect($t->fresh()->lock_code)->toBe('1111');
    $page()->fillForm(['lock_code' => '2222'])->call('save')->assertHasNoFormErrors();
    expect($t->fresh()->lock_code)->toBe('2222');
    $page()->fillForm(['lock_type' => 'none'])->call('save')->assertHasNoFormErrors();
    expect($t->fresh()->hasLockCode())->toBeFalse();
});

it('lets the owner correct the deposit, on the record', function () {
    $this->actingAs($this->s['owner']);
    Livewire::test(EditTicket::class, ['record' => $this->t->id])->fillForm(['deposit' => 50])->call('save')->assertHasNoFormErrors();
    $e = $this->t->refresh()->events->last();
    expect($this->t->deposit)->toBe(5000)->and($e->is_public)->toBeFalse()->and($e->note)->toContain('50 ₪');
});

it('returns a wrong part to stock from the dashboard', function () {
    $line = app(AddPart::class)->handle($this->t, $this->p->id, 2, $this->s['tech'])['line'];
    $this->actingAs($this->s['reception']);
    Livewire::test(ViewTicket::class, ['record' => $this->t->id])->callAction('removePart', ['line_id' => $line->id])->assertHasNoActionErrors();
    expect($this->t->parts()->count())->toBe(0)->and($this->p->fresh()->quantity)->toBe(5);
});

it('keeps the customer message on the ticket for the technician', function () {
    $t = advance($this->t, S::WaitingApproval, $this->s['reception']);
    $this->actingAs($this->s['tech'])->getJson("/api/v1/tickets/{$t->id}")->assertOk()
        ->assertJsonPath('data.whatsapp_url', fn ($u) => str_starts_with((string) $u, 'https://wa.me/'));
    ($this->move)($t, S::Approved);
    $this->getJson("/api/v1/tickets/{$t->id}")->assertJsonPath('data.whatsapp_url', null);
});
