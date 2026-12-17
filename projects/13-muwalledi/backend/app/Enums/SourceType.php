<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SourceType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Diesel = 'diesel';
    case Solar = 'solar';
    case Hybrid = 'hybrid';

    public static function translationKey(): string
    {
        return 'source_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Diesel => 'gray',
            self::Solar => 'warning',
            self::Hybrid => 'info',
        };
    }
}
