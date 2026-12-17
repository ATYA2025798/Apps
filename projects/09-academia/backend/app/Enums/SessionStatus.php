<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SessionStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Scheduled = 'scheduled';
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public static function translationKey(): string
    {
        return 'session_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'gray',
            self::Open => 'success',
            self::Closed => 'primary',
            self::Cancelled => 'danger',
        };
    }

    public function isHeld(): bool
    {
        return $this === self::Closed;
    }
}
