<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DeviceType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Phone = 'phone';
    case Tablet = 'tablet';
    case Laptop = 'laptop';
    case Other = 'other';

    public static function translationKey(): string
    {
        return 'device_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Phone => 'primary',
            self::Tablet => 'info',
            self::Laptop => 'gray',
            self::Other => 'gray',
        };
    }
}
