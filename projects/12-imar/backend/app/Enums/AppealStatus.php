<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AppealStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public static function translationKey(): string
    {
        return 'appeal_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }
}
