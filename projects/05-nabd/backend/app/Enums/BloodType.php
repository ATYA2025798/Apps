<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

/**
 * ABO/Rh blood groups. Compatibility rules live in App\Domain\Compatibility\BloodCompatibility.
 * Labels are the international notation (same in Arabic UIs: "O-", "AB+").
 */
enum BloodType: string implements HasColor, HasLabelContract
{
    case ONeg = 'O-';
    case OPos = 'O+';
    case ANeg = 'A-';
    case APos = 'A+';
    case BNeg = 'B-';
    case BPos = 'B+';
    case ABNeg = 'AB-';
    case ABPos = 'AB+';

    public function abo(): string
    {
        return rtrim($this->value, '+-');
    }

    public function isRhPositive(): bool
    {
        return str_ends_with($this->value, '+');
    }

    public function label(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        return $this->value;
    }

    public function getColor(): string
    {
        return 'primary';
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->value;
        }

        return $out;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, self::cases());
    }
}
