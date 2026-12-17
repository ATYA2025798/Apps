<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel as HasLabelContract;
use Filament\Support\Icons\Heroicon;

enum Urgency: string implements HasColor, HasIcon, HasLabelContract
{
    use HasLabel;

    case Critical = 'critical';
    case Urgent = 'urgent';
    case Normal = 'normal';

    public static function translationKey(): string
    {
        return 'urgency';
    }

    public function color(): string
    {
        return match ($this) {
            self::Critical => 'primary',
            self::Urgent => 'warning',
            self::Normal => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Critical => Heroicon::Bolt,
            self::Urgent => Heroicon::Clock,
            self::Normal => Heroicon::MinusCircle,
        };
    }

    /** Lower = more urgent (for sorting). */
    public function rank(): int
    {
        return match ($this) {
            self::Critical => 0,
            self::Urgent => 1,
            self::Normal => 2,
        };
    }
}
