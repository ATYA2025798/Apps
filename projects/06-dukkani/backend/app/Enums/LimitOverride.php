<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum LimitOverride: string implements HasColor, HasLabelContract
{
    use HasLabel;

    /** The sale did not exceed the limit (or had no debt). */
    case None = 'none';
    /** Recorded by the owner himself. */
    case Owner = 'owner';
    /** A cashier entered the owner's PIN and it matched. */
    case Pin = 'pin';
    /** Offline sale: PIN missing or wrong — accepted (goods already left) but flagged for review. */
    case Unverified = 'unverified';

    public static function translationKey(): string
    {
        return 'limit_override';
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::Owner => 'primary',
            self::Pin => 'success',
            self::Unverified => 'danger',
        };
    }
}
