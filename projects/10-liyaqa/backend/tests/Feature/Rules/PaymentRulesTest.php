<?php

use App\Actions\Payments\RecordPayment;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\Pdf\MemberCardPdf;
use App\Services\Pdf\ReceiptPdf;

it('records a payment with an exchange-rate snapshot and a receipt number', function () {
    $s = subscribe(Member::factory()->create(), Plan::factory()->create(['price_minor' => 40000, 'currency' => Currency::ILS]));
    $p = app(RecordPayment::class)->handle($s, 10000, Currency::USD, PaymentMethod::Cash, null, '3.65');
    expect($p->amount_ils_minor)->toBe(36500)->and($p->rate_to_ils)->toStartWith('3.65')
        ->and($p->receipt_no)->toBe(sprintf('R26-%06d', $p->id));

    Setting::put('usd_to_ils', '4.0');
    // ₪365 paid via USD counts in ILS → balance 400 - 365 = 35
    expect($s->refresh()->paidMinor())->toBe(36500)->and($s->balanceMinor())->toBe(3500);
});

it('converts ILS payments on a USD subscription with the current rate', function () {
    Setting::put('usd_to_ils', '3.7');
    $s = subscribe(Member::factory()->create(), Plan::factory()->create(['price_minor' => 40000, 'currency' => Currency::USD]));
    app(RecordPayment::class)->handle($s, 37000, Currency::ILS, PaymentMethod::Transfer);
    expect($s->refresh()->paidMinor())->toBe(10000)->and($s->balanceMinor())->toBe(30000);
});

it('refuses zero amounts and cancelled subscriptions', function () {
    $s = subscribe(Member::factory()->create());
    expect(fn () => app(RecordPayment::class)->handle($s, 0, Currency::ILS, PaymentMethod::Cash))->toThrow(BusinessRuleException::class);
    $s->update(['status' => SubscriptionStatus::Cancelled]);
    expect(fn () => app(RecordPayment::class)->handle($s, 100, Currency::ILS, PaymentMethod::Cash))->toThrow(BusinessRuleException::class);
});

it('renders an Arabic receipt PDF and a member card PDF', function () {
    $s = subscribe(Member::factory()->create(['name' => 'يوسف النجار']));
    $p = app(RecordPayment::class)->handle($s, 15000, Currency::ILS, PaymentMethod::Cash);
    $pdf = app(ReceiptPdf::class)->render($p);
    expect(substr($pdf, 0, 5))->toBe('%PDF-');
    $cards = app(MemberCardPdf::class)->render(Member::all());
    expect(substr($cards, 0, 5))->toBe('%PDF-');
});
