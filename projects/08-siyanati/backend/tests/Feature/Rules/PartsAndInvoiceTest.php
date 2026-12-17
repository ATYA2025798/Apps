<?php

use App\Actions\Billing\IssueInvoice;
use App\Actions\Tickets\AddPart;
use App\Actions\Tickets\ChangeStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus as S;
use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'deposit' => 5000]);
    $this->p = part();
});

it('takes parts from stock with a price snapshot', function () {
    $r = app(AddPart::class)->handle($this->t, $this->p->id, 2, $this->s['tech']);
    $this->p->update(['sell_price' => 99999]);

    expect($r['created'])->toBeTrue()
        ->and($this->p->fresh()->quantity)->toBe(3)
        ->and($r['line']->unit_price)->toBe(18000)
        ->and($r['line']->unit_cost)->toBe(10000)
        ->and($this->t->partsTotal())->toBe(36000);
});

it('refuses more than the stock', function () {
    app(AddPart::class)->handle($this->t, $this->p->id, 6, $this->s['tech']);
})->throws(BusinessRuleException::class, 'المتوفر: 5');

it('is idempotent by client_uuid', function () {
    $uuid = (string) Str::uuid();
    $a = app(AddPart::class)->handle($this->t, $this->p->id, 1, $this->s['tech'], $uuid);
    $b = app(AddPart::class)->handle($this->t, $this->p->id, 1, $this->s['tech'], $uuid);
    expect($b['created'])->toBeFalse()->and($b['line']->id)->toBe($a['line']->id)->and($this->p->fresh()->quantity)->toBe(4);

    expect(fn () => app(AddPart::class)->handle(intake(), $this->p->id, 1, null, $uuid))->toThrow(BusinessRuleException::class);
});

it('puts stock back when a line is removed', function () {
    $line = app(AddPart::class)->handle($this->t, $this->p->id, 2, $this->s['tech'])['line'];
    app(AddPart::class)->remove($line);
    expect($this->p->fresh()->quantity)->toBe(5)->and($this->t->parts()->count())->toBe(0);
});

it('computes the invoice: labor + parts − discount − deposit', function () {
    app(AddPart::class)->handle($this->t, $this->p->id, 1, null);
    $inv = app(IssueInvoice::class)->handle($this->t, 6000, 1000, null, null, $this->s['reception']);

    expect($inv->parts_total)->toBe(18000)
        ->and($inv->total)->toBe(23000)
        ->and($inv->deposit)->toBe(5000)
        ->and($inv->remaining)->toBe(18000)
        ->and($inv->isPaid())->toBeFalse();

    $inv = app(IssueInvoice::class)->handle($this->t, 6000, 1000, 18000, PaymentMethod::EWallet);
    expect($inv->isPaid())->toBeTrue()->and($inv->remaining)->toBe(0)->and($inv->collected())->toBe(23000)
        ->and($inv->payment_method)->toBe(PaymentMethod::EWallet);
});

it('rejects overpayment, oversize discount and payment without a method', function () {
    expect(fn () => app(IssueInvoice::class)->handle($this->t, 6000, 0, 999999, PaymentMethod::Cash))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(IssueInvoice::class)->handle($this->t, 6000, 7000))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(IssueInvoice::class)->handle($this->t, 6000, 0, 500))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(IssueInvoice::class)->handle($this->t, -1))->toThrow(BusinessRuleException::class);
});

it('treats a deposit that covers everything as paid', function () {
    $inv = app(IssueInvoice::class)->handle($this->t, 3000);
    expect($inv->remaining)->toBe(0)->and($inv->isPaid())->toBeTrue()->and($inv->collected())->toBe(3000);
});

it('locks a paid invoice and its parts', function () {
    app(IssueInvoice::class)->handle($this->t, 6000, 0, 1000, PaymentMethod::Cash);
    expect(fn () => app(IssueInvoice::class)->handle($this->t, 9000))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(AddPart::class)->handle($this->t->refresh(), $this->p->id, 1, null))->toThrow(BusinessRuleException::class);
});

it('refuses parts and invoices on delivered tickets', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    app(IssueInvoice::class)->handle($t, 30000, 0, 25000, PaymentMethod::Cash);
    $t = app(ChangeStatus::class)->handle($t, S::Delivered, $this->s['reception'])['ticket'];
    expect(fn () => app(AddPart::class)->handle($t, $this->p->id, 1, null))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(IssueInvoice::class)->handle($t, 1))->toThrow(BusinessRuleException::class);
});

// E2E regression (2026-12-17): "المدفوع الآن" is the money received now — a partial payment then the rest must settle the invoice.
it('adds a second payment to the first instead of replacing it', function () {
    // labor 300 − deposit 50 = 250 due
    $first = app(IssueInvoice::class)->handle($this->t, 30000, 0, 10000, PaymentMethod::Cash);
    expect($first->amount_paid)->toBe(10000)->and($first->remaining)->toBe(15000)->and($first->isPaid())->toBeFalse();

    $second = app(IssueInvoice::class)->handle($this->t->refresh(), 30000, 0, 15000, PaymentMethod::EWallet);
    expect($second->amount_paid)->toBe(25000)->and($second->remaining)->toBe(0)->and($second->isPaid())->toBeTrue()
        ->and($second->collected())->toBe(30000);
});

it('refuses a second payment above what is still due and names the true remainder', function () {
    app(IssueInvoice::class)->handle($this->t, 30000, 0, 10000, PaymentMethod::Cash);
    expect(fn () => app(IssueInvoice::class)->handle($this->t->refresh(), 30000, 0, 15001, PaymentMethod::Cash))
        ->toThrow(BusinessRuleException::class, '150');
    expect($this->t->refresh()->invoice->amount_paid)->toBe(10000);
});

it('keeps the paid amount when the invoice is only edited (no new payment)', function () {
    app(IssueInvoice::class)->handle($this->t, 30000, 0, 10000, PaymentMethod::Cash);
    $inv = app(IssueInvoice::class)->handle($this->t->refresh(), 30000, 2000);
    expect($inv->amount_paid)->toBe(10000)->and($inv->remaining)->toBe(13000);
});
