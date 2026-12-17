<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ServiceOrderType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Disconnect = 'disconnect';
    case Reconnect = 'reconnect';

    public static function translationKey(): string
    {
        return 'service_order_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Disconnect => 'danger',
            self::Reconnect => 'success',
        };
    }
}
