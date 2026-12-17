<?php

use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\DecideQuote;
use App\Actions\Tickets\SendQuote;
use App\Enums\QuoteStatus;
use App\Enums\TicketStatus as S;
use App\Exceptions\BusinessRuleException;

beforeEach(function () {
    $this->s = shop();
    $t = intake(['technician_id' => $this->s['tech']->id]);
    $this->t = app(ChangeStatus::class)->handle($t, S::Diagnosing, $this->s['tech'])['ticket'];
    $this->items = [['description' => 'شاشة Galaxy A14', 'qty' => 1, 'unit_price' => 18000], ['description' => 'أجرة', 'qty' => 1, 'unit_price' => 4000]];
});

it('sends a quote from diagnosis and moves to waiting_approval', function () {
    $r = app(SendQuote::class)->handle($this->t, $this->items, $this->s['tech'], 'تحتاج الشاشة تبديل');
    expect($r['ticket']->status)->toBe(S::WaitingApproval)
        ->and($r['quote']->total)->toBe(22000)
        ->and($r['quote']->status)->toBe(QuoteStatus::Sent)
        ->and($r['quote']->sent_at)->not->toBeNull();
});

it('refuses empty quotes, quotes before diagnosis and quotes from another technician', function () {
    expect(fn () => app(SendQuote::class)->handle($this->t, [['description' => ' ', 'qty' => 1, 'unit_price' => 1]], $this->s['tech']))->toThrow(BusinessRuleException::class);
    expect(fn () => app(SendQuote::class)->handle(intake(), $this->items, $this->s['reception']))->toThrow(BusinessRuleException::class);
    expect(fn () => app(SendQuote::class)->handle($this->t, $this->items, $this->s['tech2']))->toThrow(BusinessRuleException::class);
});

it('records the customer approval time from the tracking page', function () {
    $q = app(SendQuote::class)->handle($this->t, $this->items, $this->s['tech'])['quote'];
    $t = app(DecideQuote::class)->handle($this->t->refresh(), $q->id, true, 'تمام <b>شكراً</b>');

    expect($t->status)->toBe(S::Approved)
        ->and($q->fresh()->status)->toBe(QuoteStatus::Approved)
        ->and($q->fresh()->decided_via)->toBe('tracking_page')
        ->and($q->fresh()->decided_at->equalTo(now()))->toBeTrue()
        ->and($t->events->last()->actor)->toBe('customer')
        ->and($t->events->last()->note)->toBe('تمام شكراً');
});

it('moves to rejected_by_customer when the customer rejects', function () {
    $q = app(SendQuote::class)->handle($this->t, $this->items, $this->s['tech'])['quote'];
    $t = app(DecideQuote::class)->handle($this->t->refresh(), $q->id, false);
    expect($t->status)->toBe(S::RejectedByCustomer)->and($q->fresh()->status)->toBe(QuoteStatus::Rejected);
});

it('lets a revised quote replace the pending one; only the newest can be decided', function () {
    $old = app(SendQuote::class)->handle($this->t, $this->items, $this->s['tech'])['quote'];
    $new = app(SendQuote::class)->handle($this->t->refresh(), [['description' => 'بطارية', 'qty' => 1, 'unit_price' => 9000]], $this->s['tech'])['quote'];

    expect($old->fresh()->decided_via)->toBe('superseded');
    expect(fn () => app(DecideQuote::class)->handle($this->t->refresh(), $old->id, true))->toThrow(BusinessRuleException::class);
    expect(app(DecideQuote::class)->handle($this->t->refresh(), $new->id, true)->status)->toBe(S::Approved);
    expect(fn () => app(DecideQuote::class)->handle($this->t->refresh(), $new->id, false))->toThrow(BusinessRuleException::class);
});

it('lets the front desk record a phone approval through the state machine', function () {
    $q = app(SendQuote::class)->handle($this->t, $this->items, $this->s['tech'])['quote'];
    app(ChangeStatus::class)->handle($this->t->refresh(), S::Approved, $this->s['reception'], 'وافق هاتفياً');
    expect($q->fresh()->status)->toBe(QuoteStatus::Approved)->and($q->fresh()->decided_via)->toBe('staff');
});
