<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum ReadingSource: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case App = 'app';
    case Dashboard = 'dashboard';

    public static function translationKey(): string
    {
        return 'reading_source';
    }

    public function color(): string
    {
        return match ($this) {
            self::App => 'primary',
            self::Dashboard => 'gray',
        };
    }
}
