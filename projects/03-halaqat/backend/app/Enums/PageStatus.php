<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PageStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Memorized = 'memorized';
    case ReviewDue = 'review_due';
    case Weak = 'weak';

    public static function translationKey(): string
    {
        return 'page_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Memorized => 'success',
            self::ReviewDue => 'warning',
            self::Weak => 'danger',
        };
    }
}
