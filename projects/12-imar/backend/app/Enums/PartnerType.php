<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PartnerType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Donor = 'donor';
    case Implementer = 'implementer';

    public static function translationKey(): string
    {
        return 'partner_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Donor => 'teal',
            self::Implementer => 'warning',
        };
    }
}
