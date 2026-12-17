<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum CheckInResult: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Allowed = 'allowed';
    case Denied = 'denied';

    public static function translationKey(): string
    {
        return 'check_in_result';
    }

    public function color(): string
    {
        return match ($this) {
            self::Allowed => 'success',
            self::Denied => 'danger',
        };
    }
}
