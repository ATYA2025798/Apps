<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum StudentLevel: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';

    public static function translationKey(): string
    {
        return 'student_level';
    }

    public function color(): string
    {
        return match ($this) {
            self::Beginner => 'gray',
            self::Intermediate => 'info',
            self::Advanced => 'success',
        };
    }
}
