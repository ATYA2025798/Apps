<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DonationType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Cash = 'cash';
    case InKind = 'in_kind';

    public static function translationKey(): string
    {
        return 'donation_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Cash => 'success',
            self::InKind => 'info',
        };
    }
}
