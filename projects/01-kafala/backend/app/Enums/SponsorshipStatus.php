<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SponsorshipStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Active = 'active';
    case Paused = 'paused';
    case Ended = 'ended';

    public static function translationKey(): string
    {
        return 'sponsorship_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Paused => 'warning',
            self::Ended => 'gray',
        };
    }
}
