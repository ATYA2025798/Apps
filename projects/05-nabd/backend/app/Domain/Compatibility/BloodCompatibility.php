<?php

namespace App\Domain\Compatibility;

use App\Enums\BloodType;
use App\Enums\Component;

/**
 * Donor → recipient compatibility (guidance only; the blood bank decides after cross-matching).
 *
 * - Whole blood / red cells (spec §3 table): O- gives to all; ABO antigens of the donor must be present
 *   in the recipient, and an Rh- recipient only receives Rh- blood.
 * - Plasma: reversed ABO (AB is the universal plasma donor, O gives plasma only to O); Rh is irrelevant.
 * - Platelets: ABO-identical, and an Rh- recipient needs an Rh- donor (conservative choice, see spec "قرارات").
 */
final class BloodCompatibility
{
    /** Red-cell compatibility table from the spec, donor => recipients. */
    private const RED_CELLS = [
        'O-' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
        'O+' => ['O+', 'A+', 'B+', 'AB+'],
        'A-' => ['A-', 'A+', 'AB-', 'AB+'],
        'A+' => ['A+', 'AB+'],
        'B-' => ['B-', 'B+', 'AB-', 'AB+'],
        'B+' => ['B+', 'AB+'],
        'AB-' => ['AB-', 'AB+'],
        'AB+' => ['AB+'],
    ];

    /** Plasma ABO table, donor ABO => recipient ABOs. */
    private const PLASMA_ABO = [
        'O' => ['O'],
        'A' => ['A', 'O'],
        'B' => ['B', 'O'],
        'AB' => ['AB', 'A', 'B', 'O'],
    ];

    public static function canDonate(BloodType $donor, BloodType $recipient, Component $component = Component::Whole): bool
    {
        return match ($component) {
            Component::Whole => in_array($recipient->value, self::RED_CELLS[$donor->value], true),
            Component::Plasma => in_array($recipient->abo(), self::PLASMA_ABO[$donor->abo()], true),
            Component::Platelets => $donor->abo() === $recipient->abo()
                && ($recipient->isRhPositive() || ! $donor->isRhPositive()),
        };
    }

    /**
     * Donor blood types that can give this component to the recipient.
     *
     * @return list<BloodType>
     */
    public static function donorsFor(BloodType $recipient, Component $component = Component::Whole): array
    {
        return array_values(array_filter(
            BloodType::cases(),
            fn (BloodType $donor) => self::canDonate($donor, $recipient, $component),
        ));
    }

    /**
     * Recipient blood types this donor can give the component to.
     *
     * @return list<BloodType>
     */
    public static function recipientsOf(BloodType $donor, Component $component = Component::Whole): array
    {
        return array_values(array_filter(
            BloodType::cases(),
            fn (BloodType $recipient) => self::canDonate($donor, $recipient, $component),
        ));
    }
}
