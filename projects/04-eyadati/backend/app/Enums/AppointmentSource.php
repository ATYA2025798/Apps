<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AppointmentSource: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case App = 'app';
    case Web = 'web';
    case Phone = 'phone';
    case WalkIn = 'walk_in';

    public static function translationKey(): string
    {
        return 'appointment_source';
    }

    public function color(): string
    {
        return match ($this) {
            self::App => 'primary',
            self::Web => 'info',
            self::Phone => 'gray',
            self::WalkIn => 'warning',
        };
    }
}
