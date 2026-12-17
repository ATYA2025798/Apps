<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum BatchStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Planned = 'planned';
    case Cooking = 'cooking';
    case Distributing = 'distributing';
    case Closed = 'closed';

    public static function translationKey(): string
    {
        return 'batch_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::Cooking => 'warning',
            self::Distributing => 'primary',
            self::Closed => 'success',
        };
    }

    /** Allowed forward transition (planned → cooking → distributing → closed). */
    public function next(): ?self
    {
        return match ($this) {
            self::Planned => self::Cooking,
            self::Cooking => self::Distributing,
            self::Distributing => self::Closed,
            self::Closed => null,
        };
    }

    /** Claims are accepted while distributing; late (offline) claims are still accepted after closing. */
    public function acceptsClaims(): bool
    {
        return $this === self::Distributing || $this === self::Closed;
    }
}
