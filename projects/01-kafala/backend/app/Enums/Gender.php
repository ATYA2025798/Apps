<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum Gender: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Male = 'male';
    case Female = 'female';

    public static function translationKey(): string
    {
        return 'gender';
    }

    public function color(): string
    {
        return match ($this) {
            self::Male => 'info',
            self::Female => 'primary',
        };
    }
}
