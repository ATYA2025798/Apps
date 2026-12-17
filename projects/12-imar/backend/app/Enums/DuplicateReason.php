<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DuplicateReason: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Distance = 'distance';
    case OwnerId = 'owner_id';
    case Both = 'both';

    public static function translationKey(): string
    {
        return 'duplicate_reason';
    }

    public function color(): string
    {
        return match ($this) {
            self::Distance => 'warning',
            self::OwnerId => 'info',
            self::Both => 'danger',
        };
    }
}
