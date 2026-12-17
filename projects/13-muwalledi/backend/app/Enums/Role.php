<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Role: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Admin = 'admin';
    case Accountant = 'accountant';
    case Collector = 'collector';
    case Subscriber = 'subscriber';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Accountant => 'info',
            self::Collector => 'warning',
            self::Subscriber => 'gray',
        };
    }
}
