<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case KitchenManager = 'kitchen_manager';
    case Distributor = 'distributor';
    case Donor = 'donor';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::KitchenManager => 'primary',
            self::Distributor => 'warning',
            self::Donor => 'success',
        };
    }
}
