<?php

use App\Support\Period;
use App\Support\Phone;
use Carbon\CarbonImmutable;

it('computes quarter labels and bounds', function () {
    expect(Period::quarter(CarbonImmutable::parse('2026-11-05')))->toBe('2026-Q4')
        ->and(Period::quarter(CarbonImmutable::parse('2026-01-01')))->toBe('2026-Q1')
        ->and(Period::monthsOfQuarter('2026-Q2'))->toBe(['2026-04', '2026-05', '2026-06']);
    [$from, $to] = Period::quarterBounds('2026-Q4');
    expect($from->toDateString())->toBe('2026-10-01')->and($to->toDateString())->toBe('2026-12-31');
});

it('validates YYYY-MM months', function () {
    expect(Period::isValidMonth('2026-12'))->toBeTrue()
        ->and(Period::isValidMonth('2026-13'))->toBeFalse()
        ->and(Period::isValidMonth('26-12'))->toBeFalse();
});

it('names months in Arabic (Levantine)', function () {
    expect(Period::arabicMonth('2026-12'))->toBe('كانون الأول 2026');
});

it('validates local and international phones and builds wa.me numbers', function () {
    expect(Phone::isLocal('0599123456'))->toBeTrue()
        ->and(Phone::isLocal('599123456'))->toBeFalse()
        ->and(Phone::isInternational('+966555012345'))->toBeTrue()
        ->and(Phone::isInternational('00966555012345'))->toBeFalse()
        ->and(Phone::forWhatsApp('0599123456'))->toBe('970599123456')
        ->and(Phone::forWhatsApp('+966555012345'))->toBe('966555012345');
});
