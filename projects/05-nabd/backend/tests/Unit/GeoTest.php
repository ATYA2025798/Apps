<?php

use App\Support\Geo;

it('computes great-circle distances', function () {
    // Gaza City centre → Khan Younis centre ≈ 25 km
    expect(Geo::distanceKm(31.52, 34.45, 31.34, 34.30))->toBeGreaterThan(23)->toBeLessThan(26)
        ->and(Geo::distanceKm(31.52, 34.45, 31.52, 34.45))->toBe(0.0);
});

it('rounds donor coordinates to about 1 km', function () {
    expect(Geo::approximate(31.523456))->toBe(31.52)
        ->and(Geo::approximate(null))->toBeNull();
});
