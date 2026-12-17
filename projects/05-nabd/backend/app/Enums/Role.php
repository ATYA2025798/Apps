<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case HospitalStaff = 'hospital_staff';
    case Donor = 'donor';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::HospitalStaff => 'info',
            self::Donor => 'gray',
        };
    }

    /** @return list<string> */
    public static function dashboardRoles(): array
    {
        return [self::Admin->value, self::HospitalStaff->value];
    }
}
