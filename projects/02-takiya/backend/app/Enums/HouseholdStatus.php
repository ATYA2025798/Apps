<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum HouseholdStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Active = 'active';
    case Suspended = 'suspended';

    public static function translationKey(): string
    {
        return 'household_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'danger',
        };
    }
}
