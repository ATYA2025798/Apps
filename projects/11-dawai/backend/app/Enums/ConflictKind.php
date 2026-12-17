<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ConflictKind: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Insufficient = 'insufficient';
    case ExpiredBatch = 'expired_batch';

    public static function translationKey(): string
    {
        return 'conflict_kind';
    }

    public function color(): string
    {
        return match ($this) {
            self::Insufficient => 'warning',
            self::ExpiredBatch => 'danger',
        };
    }
}
