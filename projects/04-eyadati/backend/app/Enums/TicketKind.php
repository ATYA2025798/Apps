<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum TicketKind: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Appointment = 'appointment';
    case WalkIn = 'walk_in';

    public static function translationKey(): string
    {
        return 'ticket_kind';
    }

    public function color(): string
    {
        return match ($this) {
            self::Appointment => 'primary',
            self::WalkIn => 'warning',
        };
    }
}
