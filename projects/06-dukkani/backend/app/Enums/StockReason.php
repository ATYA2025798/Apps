<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum StockReason: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Sale = 'sale';
    case Purchase = 'purchase';
    case Adjust = 'adjust';
    case Damage = 'damage';

    public static function translationKey(): string
    {
        return 'stock_reason';
    }

    public function color(): string
    {
        return match ($this) {
            self::Sale => 'info',
            self::Purchase => 'success',
            self::Adjust => 'gray',
            self::Damage => 'danger',
        };
    }
}
