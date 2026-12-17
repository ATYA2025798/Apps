<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum UpdateType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Academic = 'academic';
    case Health = 'health';
    case General = 'general';

    public static function translationKey(): string
    {
        return 'update_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Academic => 'info',
            self::Health => 'danger',
            self::General => 'gray',
        };
    }
}
