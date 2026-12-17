<?php

use App\Domain\Compatibility\BloodCompatibility;
use App\Enums\BloodType;
use App\Enums\Component;

/*
 * Acceptance criterion §8.1: all 64 donor→recipient red-cell cases from the spec table are covered.
 * Expected matrix written out by hand from the spec (rows = donor, columns = recipient).
 */
const RECIPIENTS = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];

const RED_CELL_MATRIX = [
    //        O-  O+  A-  A+  B-  B+  AB- AB+
    'O-' => [1,  1,  1,  1,  1,  1,  1,  1],
    'O+' => [0,  1,  0,  1,  0,  1,  0,  1],
    'A-' => [0,  0,  1,  1,  0,  0,  1,  1],
    'A+' => [0,  0,  0,  1,  0,  0,  0,  1],
    'B-' => [0,  0,  0,  0,  1,  1,  1,  1],
    'B+' => [0,  0,  0,  0,  0,  1,  0,  1],
    'AB-' => [0, 0,  0,  0,  0,  0,  1,  1],
    'AB+' => [0, 0,  0,  0,  0,  0,  0,  1],
];

/** Plasma: reversed ABO, Rh irrelevant. */
const PLASMA_MATRIX = [
    //        O-  O+  A-  A+  B-  B+  AB- AB+
    'O-' => [1,  1,  0,  0,  0,  0,  0,  0],
    'O+' => [1,  1,  0,  0,  0,  0,  0,  0],
    'A-' => [1,  1,  1,  1,  0,  0,  0,  0],
    'A+' => [1,  1,  1,  1,  0,  0,  0,  0],
    'B-' => [1,  1,  0,  0,  1,  1,  0,  0],
    'B+' => [1,  1,  0,  0,  1,  1,  0,  0],
    'AB-' => [1, 1,  1,  1,  1,  1,  1,  1],
    'AB+' => [1, 1,  1,  1,  1,  1,  1,  1],
];

/** Platelets: ABO-identical; Rh- recipients need Rh- donors. */
const PLATELET_MATRIX = [
    //        O-  O+  A-  A+  B-  B+  AB- AB+
    'O-' => [1,  1,  0,  0,  0,  0,  0,  0],
    'O+' => [0,  1,  0,  0,  0,  0,  0,  0],
    'A-' => [0,  0,  1,  1,  0,  0,  0,  0],
    'A+' => [0,  0,  0,  1,  0,  0,  0,  0],
    'B-' => [0,  0,  0,  0,  1,  1,  0,  0],
    'B+' => [0,  0,  0,  0,  0,  1,  0,  0],
    'AB-' => [0, 0,  0,  0,  0,  0,  1,  1],
    'AB+' => [0, 0,  0,  0,  0,  0,  0,  1],
];

/** @return array<string, array{string, string, bool}> */
function cases(array $matrix): array
{
    $out = [];
    foreach ($matrix as $donor => $row) {
        foreach (RECIPIENTS as $i => $recipient) {
            $out["{$donor} → {$recipient}"] = [$donor, $recipient, (bool) $row[$i]];
        }
    }

    return $out;
}

it('has exactly 64 red-cell cases', fn () => expect(cases(RED_CELL_MATRIX))->toHaveCount(64));

it('follows the spec red-cell table (whole blood)', function (string $donor, string $recipient, bool $ok) {
    expect(BloodCompatibility::canDonate(BloodType::from($donor), BloodType::from($recipient), Component::Whole))->toBe($ok);
})->with(cases(RED_CELL_MATRIX));

it('follows the reversed ABO table for plasma', function (string $donor, string $recipient, bool $ok) {
    expect(BloodCompatibility::canDonate(BloodType::from($donor), BloodType::from($recipient), Component::Plasma))->toBe($ok);
})->with(cases(PLASMA_MATRIX));

it('follows the ABO-identical + Rh rule for platelets', function (string $donor, string $recipient, bool $ok) {
    expect(BloodCompatibility::canDonate(BloodType::from($donor), BloodType::from($recipient), Component::Platelets))->toBe($ok);
})->with(cases(PLATELET_MATRIX));

it('lists O- as the universal red-cell donor and AB+ as the universal recipient', function () {
    expect(BloodCompatibility::recipientsOf(BloodType::ONeg))->toHaveCount(8)
        ->and(BloodCompatibility::donorsFor(BloodType::ABPos))->toHaveCount(8)
        ->and(array_map(fn ($t) => $t->value, BloodCompatibility::donorsFor(BloodType::ONeg)))->toBe(['O-']);
});

it('lists AB as the universal plasma donor', function () {
    expect(BloodCompatibility::recipientsOf(BloodType::ABPos, Component::Plasma))->toHaveCount(8)
        ->and(array_map(fn ($t) => $t->value, BloodCompatibility::donorsFor(BloodType::APos, Component::Plasma)))->toBe(['A-', 'A+', 'AB-', 'AB+']);
});

it('isolates blood group labels so right-to-left pages show "B-" and not "-B"', function () {
    expect(BloodType::BNeg->getLabel())->toBe("\u{2066}B-\u{2069}")
        ->and(BloodType::options()['AB+'])->toBe("\u{2066}AB+\u{2069}")
        ->and(BloodType::BNeg->value)->toBe('B-');
});
