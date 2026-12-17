<?php

use App\Models\Setting;
use App\Support\PortionRules;

it('maps family size to portions with the default tiers (1–3 → 1, 4–6 → 2, 7+ → 3)', function (int $members, int $portions) {
    expect(PortionRules::parse('3:1,6:2,*:3')->portionsFor($members))->toBe($portions);
})->with([[1, 1], [3, 1], [4, 2], [6, 2], [7, 3], [15, 3], [0, 1]]);

it('reads the rule from settings so the admin can change it', function () {
    Setting::put('portion_rules', '2:1,5:2,8:3,*:4');
    expect(PortionRules::current()->portionsFor(9))->toBe(4)
        ->and(PortionRules::current()->portionsFor(2))->toBe(1);
});

it('rejects malformed or unordered rules', function (string $rule) {
    expect(PortionRules::isValid($rule))->toBeFalse();
})->with(['', '3:1,6:2', '6:2,3:1,*:3', '3:0,*:1', 'a:b', '*:2,3:1', '3:1,*:2,*:3']);

it('describes the rule for humans and exports tiers for the app', function () {
    $r = PortionRules::parse('3:1,6:2,*:3');
    expect($r->describe())->toBe('1–3 → 1 · 4–6 → 2 · 7+ → 3')
        ->and($r->toArray())->toBe([['max' => 3, 'portions' => 1], ['max' => 6, 'portions' => 2], ['max' => null, 'portions' => 3]]);
});
