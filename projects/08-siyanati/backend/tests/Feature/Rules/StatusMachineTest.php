<?php

use App\Actions\Billing\IssueInvoice;
use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\SendQuote;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus as S;
use App\Exceptions\BusinessRuleException;

beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'lock_type' => 'pin', 'lock_code' => '1379']);
    $this->move = fn ($t, S $to, $by = null, array $o = []) => app(ChangeStatus::class)->handle($t, $to, $by ?? $this->s['reception'], null, true, $o);
});

it('walks the full happy path and records every step on the timeline', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    app(IssueInvoice::class)->handle($t, 5000, 0, 5000, PaymentMethod::Cash, $this->s['reception']);
    $t = ($this->move)($t, S::Delivered, null, ['warranty_days' => 30])['ticket'];

    expect($t->status)->toBe(S::Delivered)
        ->and($t->events->pluck('status')->map->value->all())->toBe(['received', 'diagnosing', 'waiting_approval', 'approved', 'repairing', 'testing', 'ready', 'delivered'])
        ->and($t->ready_at)->not->toBeNull()
        ->and($t->delivered_at)->not->toBeNull();
});

it('refuses illegal jumps (acceptance criterion)', function (S $to) {
    ($this->move)($this->t, $to);
})->with([S::Approved, S::Repairing, S::Testing, S::Ready, S::Delivered, S::WaitingParts, S::RejectedByCustomer, S::Received])
    ->throws(BusinessRuleException::class);

it('refuses moves out of delivered', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    app(IssueInvoice::class)->handle($t, 5000, 0, 5000, PaymentMethod::Cash);
    $t = ($this->move)($t, S::Delivered)['ticket'];
    foreach (S::cases() as $to) {
        expect(fn () => ($this->move)($t, $to))->toThrow(BusinessRuleException::class);
    }
});

it('needs a sent quote before waiting_approval', function () {
    $t = ($this->move)($this->t, S::Diagnosing)['ticket'];
    ($this->move)($t, S::WaitingApproval);
})->throws(BusinessRuleException::class, 'عرض سعر');

it('lets the assigned technician work but not another technician', function () {
    $t = app(ChangeStatus::class)->handle($this->t, S::Diagnosing, $this->s['tech'])['ticket'];
    expect($t->status)->toBe(S::Diagnosing);
    expect(fn () => app(ChangeStatus::class)->handle($t, S::CannotRepair, $this->s['tech2']))->toThrow(BusinessRuleException::class);
});

it('keeps approval and hand-over away from technicians', function () {
    $t = advance($this->t, S::WaitingApproval, $this->s['reception']);
    expect(fn () => app(ChangeStatus::class)->handle($t, S::Approved, $this->s['tech']))->toThrow(BusinessRuleException::class, 'الاستقبال');
});

it('does not hand over before the invoice is fully paid (spec rule)', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    expect(fn () => ($this->move)($t, S::Delivered))->toThrow(BusinessRuleException::class, 'الفاتورة');

    app(IssueInvoice::class)->handle($t, 5000, 0, 1000, PaymentMethod::Cash);  // partial
    expect(fn () => ($this->move)($t->refresh(), S::Delivered))->toThrow(BusinessRuleException::class);

    app(IssueInvoice::class)->handle($t, 5000, 0, 4000, PaymentMethod::Cash);  // rest (added to the 1000 already paid)
    expect(($this->move)($t->refresh(), S::Delivered)['ticket']->status)->toBe(S::Delivered);
});

it('wipes the lock code on delivery and starts the warranty', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    app(IssueInvoice::class)->handle($t, 5000, 0, 5000, PaymentMethod::Cash);
    $t = ($this->move)($t, S::Delivered, null, ['warranty_days' => 45, 'warranty_covers' => 'الشاشة فقط'])['ticket'];

    expect(DB::table('tickets')->where('id', $t->id)->value('lock_code'))->toBeNull()
        ->and($t->hasLockCode())->toBeFalse()
        ->and($t->warranty->days)->toBe(45)
        ->and($t->warranty->covers)->toBe('الشاشة فقط')
        ->and($t->warranty->ends_at->toDateString())->toBe(now()->addDays(45)->toDateString());
});

it('gives no warranty to a device returned unrepaired', function () {
    $t = advance($this->t, S::WaitingApproval, $this->s['reception']);
    $t = ($this->move)($t, S::RejectedByCustomer)['ticket'];
    app(IssueInvoice::class)->handle($t, 2000, 0, 2000, PaymentMethod::Cash);
    $t = ($this->move)($t->refresh(), S::Delivered)['ticket'];
    expect($t->warranty)->toBeNull()->and($t->hasLockCode())->toBeFalse();
});

it('offers a wa.me link with the tracking URL at waiting_approval and ready only', function () {
    $t = ($this->move)($this->t, S::Diagnosing);
    expect($t['whatsapp'])->toBeNull();

    $r = app(SendQuote::class)->handle($t['ticket'], [['description' => 'شاشة', 'qty' => 1, 'unit_price' => 15000]], $this->s['reception']);
    expect($r['whatsapp'])->toStartWith('https://wa.me/970')
        ->and(urldecode($r['whatsapp']))->toContain($this->t->tracking_token)->toContain('150 ₪');

    $t = advance($r['ticket'], S::Testing, $this->s['reception']);
    $ready = ($this->move)($t, S::Ready);
    expect(urldecode($ready['whatsapp']))->toContain('جاهز للاستلام')->toContain('/s/'.$this->t->tracking_token);
});

it('keeps technicians off unassigned tickets (front desk assigns)', function () {
    $t = intake();
    $t = advance($t, S::Approved, $this->s['reception']);
    $t->update(['technician_id' => null]);
    expect(fn () => app(ChangeStatus::class)->handle($t, S::Repairing, $this->s['tech']))->toThrow(BusinessRuleException::class);
    $t = app(ChangeStatus::class)->handle($t, S::Repairing, $this->s['reception'])['ticket'];
    expect($t->technician_id)->toBeNull();
});

it('keeps internal notes off the public timeline', function () {
    $t = app(ChangeStatus::class)->handle($this->t, S::Diagnosing, $this->s['tech'], 'اللوحة الأم تالفة جزئياً', false)['ticket'];
    $e = $t->events->last();
    expect($e->is_public)->toBeFalse()->and($e->note)->toBe('اللوحة الأم تالفة جزئياً')->and($e->user_id)->toBe($this->s['tech']->id);
});
