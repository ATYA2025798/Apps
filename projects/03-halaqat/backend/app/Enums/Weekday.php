<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Weekday: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Sat = 'sat';
    case Sun = 'sun';
    case Mon = 'mon';
    case Tue = 'tue';
    case Wed = 'wed';
    case Thu = 'thu';
    case Fri = 'fri';

    public static function translationKey(): string
    {
        return 'weekday';
    }

    public function color(): string
    {
        return match ($this) {
            self::Sat => 'gray',
            self::Sun => 'gray',
            self::Mon => 'gray',
            self::Tue => 'gray',
            self::Wed => 'gray',
            self::Thu => 'gray',
            self::Fri => 'gray',
        };
    }
}
