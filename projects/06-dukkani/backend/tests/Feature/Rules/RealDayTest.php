<?php

use App\Actions\Cash\CloseCashSession;
use App\Actions\Cash\CurrentSession;
use App\Actions\Cash\ExpectedCash;
use App\Actions\Cash\OpenCashSession;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Ledger\ReverseEntry;
use App\Actions\Sales\RecordSale;
use App\Support\Statement;
use Illuminate\Support\Str;

// Flaws found by living a rush hour as the shop owner, his cashier and a customer in debt (2026-12-22).

it('a sale made offline and synced after the drawer was closed corrects that closing', function () {
    $s = store();
    app(OpenCashSession::class)->handle($s['cashier'], 5000);
    $this->travel(10)->minutes();
    $soldAt = now()->toIso8601String();
    $this->travel(20)->minutes();
    $closed = app(CloseCashSession::class)->handle($s['cashier'], 5650); // the 6.50 is in the drawer, the sale is not here yet
    expect($closed->difference_minor)->toBe(650);

    app(RecordSale::class)->handle($s['cashier'], salePayload([[$s['milk'], 1]], ['sold_at' => $soldAt, 'created_offline' => true]));
    expect($closed->refresh()->expected_minor)->toBe(5650)->and($closed->difference_minor)->toBe(0);
});

it('a debt payment synced after the drawer was closed corrects that closing', function () {
    $s = store();
    app(OpenCashSession::class)->handle($s['cashier'], 0);
    $this->travel(10)->minutes();
    $at = now()->toIso8601String();
    $this->travel(20)->minutes();
    $closed = app(CloseCashSession::class)->handle($s['cashier'], 2000);

    app(RecordPayment::class)->handle($s['customer'], $s['cashier'], ['amount_minor' => 2000, 'occurred_at' => $at]);
    expect($closed->refresh()->difference_minor)->toBe(0);
});

it('reversing a payment typed with one zero too many also fixes the open drawer', function () {
    $s = store();
    app(OpenCashSession::class)->handle($s['cashier'], 0);
    ['entry' => $wrong] = app(RecordPayment::class)->handle($s['customer'], $s['cashier'], ['amount_minor' => 50000]);
    app(ReverseEntry::class)->handle($wrong, $s['owner'], 'صفر زائد');
    app(RecordPayment::class)->handle($s['customer'], $s['cashier'], ['amount_minor' => 5000]);

    $session = app(CurrentSession::class)->for($s['cashier']);
    expect(app(ExpectedCash::class)->handle($session))->toBe(5000)->and($s['customer']->balanceMinor())->toBe(-5000);
});

it('a payment from a phone whose clock is ahead is accepted, not lost', function () {
    $s = store();
    $this->actingAs($s['cashier'], 'sanctum')->postJson("/api/v1/customers/{$s['customer']->id}/payments", [
        'amount_minor' => 3000, 'client_uuid' => (string) Str::uuid(), 'occurred_at' => now()->addHour()->toIso8601String(),
    ])->assertCreated();
    expect($s['customer']->ledgerEntries()->first()->occurred_at->isFuture())->toBeFalse();
});

it('the WhatsApp message never shows a minus: it says the credit is his, or that nothing is due', function () {
    $s = store();
    expect(Statement::message($s['customer']))->toContain('لا شيء عليك');
    app(RecordPayment::class)->handle($s['customer'], $s['cashier'], ['amount_minor' => 500]);
    expect(Statement::message($s['customer']))->toContain('لك')->toContain('5.00')->not->toContain('-5.00');
});
