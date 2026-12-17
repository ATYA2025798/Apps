<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum PhotoStage: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Intake = 'intake';
    case Before = 'before';
    case After = 'after';

    public static function translationKey(): string
    {
        return 'photo_stage';
    }

    public function color(): string
    {
        return match ($this) {
            self::Intake => 'gray',
            self::Before => 'warning',
            self::After => 'success',
        };
    }
}
