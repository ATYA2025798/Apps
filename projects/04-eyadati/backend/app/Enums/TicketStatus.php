<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum TicketStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Waiting = 'waiting';
    case Called = 'called';
    case Serving = 'serving';
    case Done = 'done';
    case Skipped = 'skipped';

    public static function translationKey(): string
    {
        return 'ticket_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::Called => 'warning',
            self::Serving => 'primary',
            self::Done => 'success',
            self::Skipped => 'danger',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Waiting, self::Called, self::Serving], true);
    }
}
