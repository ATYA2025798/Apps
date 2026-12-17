<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case Dispatcher = 'dispatcher';
    case Merchant = 'merchant';
    case Driver = 'driver';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Dispatcher => 'info',
            self::Merchant => 'warning',
            self::Driver => 'success',
        };
    }

    /** Roles that sign in to the Filament dashboard (merchants get a limited portal). */
    public static function dashboardRoles(): array
    {
        return [self::Admin->value, self::Dispatcher->value, self::Merchant->value];
    }

    /** Roles that may obtain an API token (driver app; merchants for integrations). */
    public static function apiRoles(): array
    {
        return [self::Driver->value, self::Merchant->value];
    }
}
