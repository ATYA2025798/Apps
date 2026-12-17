<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum SectionKind: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Men = 'men';
    case Women = 'women';
    case Mixed = 'mixed';

    public static function translationKey(): string
    {
        return 'section_kind';
    }

    public function color(): string
    {
        return match ($this) {
            self::Men => 'info',
            self::Women => 'danger',
            self::Mixed => 'gray',
        };
    }
}
