<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case Registrar = 'registrar';
    case Trainer = 'trainer';
    case Student = 'student';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Registrar => 'info',
            self::Trainer => 'success',
            self::Student => 'gray',
        };
    }

    /** Roles that sign in to the Filament dashboard. */
    public static function dashboardRoles(): array
    {
        return [self::Admin->value, self::Registrar->value, self::Trainer->value];
    }

    /** Roles that use the mobile app. */
    public static function appRoles(): array
    {
        return [self::Trainer->value, self::Student->value];
    }
}
