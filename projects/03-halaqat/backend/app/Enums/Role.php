<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case CenterManager = 'center_manager';
    case Supervisor = 'supervisor';
    case Teacher = 'teacher';
    case Parent = 'parent';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::CenterManager => 'primary',
            self::Supervisor => 'info',
            self::Teacher => 'success',
            self::Parent => 'warning',
        };
    }

    /** Roles that sign in to the Filament dashboard. */
    public static function dashboardRoles(): array
    {
        return [self::Admin->value, self::CenterManager->value, self::Supervisor->value];
    }
}
