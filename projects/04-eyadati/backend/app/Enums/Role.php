<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case ClinicAdmin = 'clinic_admin';
    case Receptionist = 'receptionist';
    case Doctor = 'doctor';
    case Patient = 'patient';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::ClinicAdmin => 'primary',
            self::Receptionist => 'info',
            self::Doctor => 'success',
            self::Patient => 'gray',
        };
    }

    /** Roles that sign in to the Filament dashboard. */
    public static function dashboardRoles(): array
    {
        return [self::ClinicAdmin->value, self::Receptionist->value, self::Doctor->value];
    }

    /** Roles that use the mobile app (doctor: the "Next" screen; patient: booking + ticket). */
    public static function appRoles(): array
    {
        return [self::Doctor->value, self::Patient->value];
    }
}
