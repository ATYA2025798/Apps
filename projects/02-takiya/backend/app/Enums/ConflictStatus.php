<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ConflictStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Pending = 'pending';
    case Approved = 'approved';
    case Voided = 'voided';

    public static function translationKey(): string
    {
        return 'conflict_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Voided => 'danger',
        };
    }
}
