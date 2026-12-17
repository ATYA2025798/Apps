<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

/** Staff roles. Customers never sign in: they use the public tracking page (/s/{token}). */
enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Owner = 'owner';
    case Receptionist = 'receptionist';
    case Technician = 'technician';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Receptionist => 'info',
            self::Technician => 'success',
        };
    }

    /** Roles that sign in to the Filament dashboard. */
    public static function dashboardRoles(): array
    {
        return [self::Owner->value, self::Receptionist->value, self::Technician->value];
    }

    /** Roles that sign in to the mobile app. */
    public static function appRoles(): array
    {
        return [self::Technician->value];
    }
}
