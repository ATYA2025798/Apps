<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum Gender: string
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
