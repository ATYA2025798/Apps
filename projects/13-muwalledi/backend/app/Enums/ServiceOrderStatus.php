<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ServiceOrderStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Pending = 'pending';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public static function translationKey(): string
    {
        return 'service_order_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Done => 'success',
            self::Cancelled => 'gray',
        };
    }
}
