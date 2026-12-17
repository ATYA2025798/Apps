<?php

use App\Enums\CaseStage;
use App\Enums\DamageLevel;
use App\Support\Geo;
use App\Support\Money;
use App\Support\OwnerId;

it('prices a BOQ line as quantity × unit price rounded half-up to the cent', function () {
    expect(Money::lineTotal(10, 2800))->toBe(28000)
        ->and(Money::lineTotal(2.5, 9000))->toBe(22500)
        ->and(Money::lineTotal(0.33, 1001))->toBe(330)   // 330.33 → 330
        ->and(Money::lineTotal(0.5, 1001))->toBe(501)    // 500.5 → 501
        ->and(Money::lineTotal('1.25', 400))->toBe(500);
});

it('formats and converts money', function () {
    config(['imar.currency' => 'USD']);
    expect(Money::format(123456))->toBe('$ 1,234.56')
        ->and(Money::format(-50))->toBe('-$ 0.50')
        ->and(Money::format(null))->toBe('—')
        ->and(Money::toMinor('12.345'))->toBe(1235)
        ->and(Money::toMajor(1999))->toBe(19.99);
});

it('measures distances in metres (haversine)', function () {
    // 0.0001° of latitude ≈ 11.1 m
    expect(Geo::distance(31.5, 34.4, 31.5001, 34.4))->toBeGreaterThan(11.0)->toBeLessThan(11.3)
        ->and(Geo::distance(31.5, 34.4, 31.5, 34.4))->toBe(0.0);
});

it('builds a bounding box that contains every point within the radius', function () {
    [$minLat, $maxLat, $minLng, $maxLng] = Geo::box(31.5, 34.4, 15);
    expect(Geo::distance(31.5, 34.4, $maxLat, 34.4))->toEqualWithDelta(15, 0.05)
        ->and(Geo::distance(31.5, 34.4, 31.5, $maxLng))->toEqualWithDelta(15, 0.05)
        ->and($minLat)->toBeLessThan(31.5)->and($minLng)->toBeLessThan(34.4);
});

it('tests a point against a polygon', function () {
    $square = [[31.0, 34.0], [31.0, 34.1], [31.1, 34.1], [31.1, 34.0]];
    expect(Geo::inPolygon(31.05, 34.05, $square))->toBeTrue()
        ->and(Geo::inPolygon(31.2, 34.05, $square))->toBeFalse();
});

it('normalises, hashes and masks owner IDs without exposing them', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    expect(OwnerId::normalize(' 00-12 345 67 '))->toBe('001234567')
        ->and(OwnerId::normalize(''))->toBeNull()
        ->and(OwnerId::hash('001234567'))->toBe(OwnerId::hash('00 1234 567'))
        ->and(OwnerId::hash('001234567'))->not->toContain('1234567')->toHaveLength(64)
        ->and(OwnerId::hash('001234568'))->not->toBe(OwnerId::hash('001234567'))
        ->and(OwnerId::mask('001234567'))->toBe('••••••567')
        ->and(OwnerId::mask(null))->toBe('—');
});

it('orders case stages strictly one after another', function () {
    expect(CaseStage::Surveyed->next())->toBe(CaseStage::Verified)
        ->and(CaseStage::Funded->next())->toBe(CaseStage::InProgress)
        ->and(CaseStage::Closed->next())->toBeNull()
        ->and(array_map(fn ($s) => $s->position(), CaseStage::cases()))->toBe([0, 1, 2, 3, 4, 5, 6]);
});

it('uses the rebuild template only for total damage', function () {
    expect(DamageLevel::Total->needsRebuild())->toBeTrue()
        ->and(DamageLevel::Severe->needsRebuild())->toBeFalse();
});
