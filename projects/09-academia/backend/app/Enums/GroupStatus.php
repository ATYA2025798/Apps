<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum GroupStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Running = 'running';
    case Finished = 'finished';

    public static function translationKey(): string
    {
        return 'group_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::Running => 'primary',
            self::Finished => 'gray',
        };
    }
}
