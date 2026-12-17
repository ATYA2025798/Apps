<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case PharmacyOwner = 'pharmacy_owner';
    case Pharmacist = 'pharmacist';
    case Patient = 'patient';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::PharmacyOwner => 'primary',
            self::Pharmacist => 'info',
            self::Patient => 'gray',
        };
    }

    public function isStaff(): bool
    {
        return $this === self::PharmacyOwner || $this === self::Pharmacist;
    }
}
