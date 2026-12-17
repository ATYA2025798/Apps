<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SubscriberCategory: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Residential = 'residential';
    case Commercial = 'commercial';
    case TentPoint = 'tent_point';

    public static function translationKey(): string
    {
        return 'subscriber_category';
    }

    public function color(): string
    {
        return match ($this) {
            self::Residential => 'primary',
            self::Commercial => 'info',
            self::TentPoint => 'warning',
        };
    }
}
