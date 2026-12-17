<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

/** Blood component requested / donated. */
enum Component: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Whole = 'whole';
    case Platelets = 'platelets';
    case Plasma = 'plasma';

    public static function translationKey(): string
    {
        return 'component';
    }

    public function color(): string
    {
        return match ($this) {
            self::Whole => 'primary',
            self::Platelets => 'warning',
            self::Plasma => 'info',
        };
    }

    /** Settings key holding the waiting period (days) after donating this component. */
    public function waitingSettingKey(): string
    {
        return 'waiting_days_'.$this->value;
    }

    public function defaultWaitingDays(): int
    {
        return match ($this) {
            self::Whole => 56,
            self::Platelets => 7,
            self::Plasma => 28,
        };
    }
}
