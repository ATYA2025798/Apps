<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum OrphanStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Waiting = 'waiting';
    case Sponsored = 'sponsored';
    case Suspended = 'suspended';
    case Graduated = 'graduated';

    public static function translationKey(): string
    {
        return 'orphan_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'warning',
            self::Sponsored => 'success',
            self::Suspended => 'danger',
            self::Graduated => 'gray',
        };
    }
}
