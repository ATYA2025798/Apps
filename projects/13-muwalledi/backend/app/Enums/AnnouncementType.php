<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AnnouncementType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case PlannedOutage = 'planned_outage';
    case Fault = 'fault';
    case Info = 'info';

    public static function translationKey(): string
    {
        return 'announcement_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::PlannedOutage => 'warning',
            self::Fault => 'danger',
            self::Info => 'info',
        };
    }
}
