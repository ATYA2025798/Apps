<?php

use App\Enums\Availability;
use App\Enums\ExpiryBand;
use App\Enums\MovementType;
use App\Support\Clock;
use App\Support\Geo;
use App\Support\Money;
use App\Support\Phone;

it('maps sellable packs to the public indicator: ≥5 available, 1–4 limited, 0 none', function (int $qty, Availability $expected) {
    expect(Availability::fromQuantity($qty))->toBe($expected);
})->with([[0, Availability::None], [1, Availability::Limited], [4, Availability::Limited], [5, Availability::Available], [500, Availability::Available], [-3, Availability::None]]);

it('classifies expiry into bands (expired / ≤30 / ≤90 / ok)', function (int $days, ExpiryBand $band) {
    expect(ExpiryBand::forDate(Clock::today()->addDays($days)))->toBe($band);
})->with([[-1, ExpiryBand::Expired], [0, ExpiryBand::Within30], [30, ExpiryBand::Within30], [31, ExpiryBand::Within90], [90, ExpiryBand::Within90], [91, ExpiryBand::Ok]]);

it('gives movement types their stock direction', function () {
    expect(MovementType::Receive->direction())->toBe(1)
        ->and(MovementType::TransferIn->direction())->toBe(1)
        ->and(MovementType::Dispense->direction())->toBe(-1)
        ->and(MovementType::Expire->direction())->toBe(-1)
        ->and(MovementType::TransferOut->direction())->toBe(-1)
        ->and(MovementType::Adjust->direction())->toBe(0);
});

it('computes great-circle distances in km', function () {
    expect(Geo::distanceKm(31.5, 34.45, 31.5, 34.45))->toBe(0.0)
        ->and(round(Geo::distanceKm(31.5210, 34.4450, 31.5130, 34.4560), 2))->toBeGreaterThan(1.2)->toBeLessThan(1.5);
});

it('parses shekel amounts to agorot without floats', function () {
    expect(Money::parse('12.5'))->toBe(1250)->and(Money::parse('0.05'))->toBe(5)->and(Money::parse('7'))->toBe(700);
});

it('validates local and international phone numbers', function () {
    expect(Phone::isLocal('0599123456'))->toBeTrue()->and(Phone::isLocal('599123456'))->toBeFalse()
        ->and(Phone::isInternational('+970599123456'))->toBeTrue();
});
