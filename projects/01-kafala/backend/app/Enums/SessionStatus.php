<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SessionStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';

    public static function translationKey(): string
    {
        return 'session_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::Submitted => 'warning',
            self::Reviewed => 'success',
        };
    }
}
