<?php

use App\Actions\Payments\RecordPayment;
use App\Actions\Sponsorships\ChangeSponsorshipStatus;
use App\Enums\SponsorshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ExchangeRate;

function paymentData(array $s, array $extra = []): array
{
    return $extra + ['sponsorship_id' => $s['sponsorship']->id, 'amount_minor' => 5000, 'currency' => 'USD',
        'period_month' => now()->subMonth()->format('Y-m'), 'paid_at' => now()->toDateString(), 'method' => 'cash'];
}

it('snapshots the exchange rate valid on the payment date and computes the ILS amount', function () {
    $s = kafalaScenario();
    ExchangeRate::factory()->create(['from_currency' => 'USD', 'rate' => '3.600000', 'date' => now()->subDays(10)->toDateString()]);
    ExchangeRate::factory()->create(['from_currency' => 'USD', 'rate' => '9.990000', 'date' => now()->addDays(5)->toDateString()]); // future: ignored

    $p = app(RecordPayment::class)->handle(paymentData($s));

    expect((string) $p->exchange_rate)->toBe('3.600000')
        ->and($p->amount_ils_minor)->toBe(18000)
        ->and($p->receipt_number)->toMatch('/^R-\d{4}-\d{6}$/');

    // later rate changes never alter a recorded payment
    ExchangeRate::query()->update(['rate' => '4.000000']);
    expect($p->fresh()->amount_ils_minor)->toBe(18000);
});

it('fails clearly when no exchange rate exists for the currency', function () {
    $s = kafalaScenario();
    app(RecordPayment::class)->handle(paymentData($s, ['currency' => 'JOD', 'amount_minor' => 35000]));
})->throws(BusinessRuleException::class);

it('uses rate 1 for ILS payments', function () {
    $s = kafalaScenario();
    $p = app(RecordPayment::class)->handle(paymentData($s, ['currency' => 'ILS', 'amount_minor' => 18000]));
    expect($p->amount_ils_minor)->toBe(18000);
});

it('allows only one payment per sponsorship and month', function () {
    $s = kafalaScenario();
    app(RecordPayment::class)->handle(paymentData($s, ['period_month' => $s['month']]));
})->throws(BusinessRuleException::class);

it('rejects months before the sponsorship start or invalid', function (string $month) {
    $s = kafalaScenario();
    app(RecordPayment::class)->handle(paymentData($s, ['period_month' => $month]));
})->with(['2020-01', '2026-13', 'December'])->throws(BusinessRuleException::class);

it('rejects payments on an ended sponsorship', function () {
    $s = kafalaScenario();
    app(ChangeSponsorshipStatus::class)->handle($s['sponsorship'], SponsorshipStatus::Ended);
    app(RecordPayment::class)->handle(paymentData($s));
})->throws(BusinessRuleException::class);
