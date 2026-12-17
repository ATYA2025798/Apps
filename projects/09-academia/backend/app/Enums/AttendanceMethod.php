<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AttendanceMethod: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Qr = 'qr';
    case Manual = 'manual';
    case System = 'system';

    public static function translationKey(): string
    {
        return 'attendance_method';
    }

    public function color(): string
    {
        return match ($this) {
            self::Qr => 'primary',
            self::Manual => 'info',
            self::System => 'gray',
        };
    }
}
