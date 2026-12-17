<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum VehicleType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Motorcycle = 'motorcycle';
    case Car = 'car';
    case Bicycle = 'bicycle';
    case Tuktuk = 'tuktuk';

    public static function translationKey(): string
    {
        return 'vehicle_type';
    }

    public function color(): string
    {
        return match ($this) {
            default => 'gray',
        };
    }
}
