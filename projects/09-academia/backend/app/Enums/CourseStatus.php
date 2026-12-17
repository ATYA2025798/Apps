<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum CourseStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Draft = 'draft';
    case Published = 'published';

    public static function translationKey(): string
    {
        return 'course_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Published => 'success',
        };
    }
}
