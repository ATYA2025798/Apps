<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum SponsorshipStatus: string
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
