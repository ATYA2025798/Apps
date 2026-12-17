<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case Reviewer = 'reviewer';
    case Partner = 'partner';
    case Engineer = 'engineer';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Reviewer => 'info',
            self::Partner => 'violet',
            self::Engineer => 'success',
        };
    }

    /** Roles that sign in to the Filament dashboard. */
    public static function dashboardRoles(): array
    {
        return [self::Admin->value, self::Reviewer->value, self::Partner->value];
    }

    /** Roles that may obtain an API token with phone + password (the field app). Owners use file number + code. */
    public static function apiRoles(): array
    {
        return [self::Engineer->value];
    }
}
