<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case Reception = 'reception';
    case Trainer = 'trainer';
    case Member = 'member';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Reception => 'primary',
            self::Trainer => 'warning',
            self::Member => 'success',
        };
    }
}
