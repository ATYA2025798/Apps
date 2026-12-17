<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum RequestStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case New = 'new';
    case Contacted = 'contacted';
    case Enrolled = 'enrolled';
    case Rejected = 'rejected';

    public static function translationKey(): string
    {
        return 'request_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Contacted => 'info',
            self::Enrolled => 'success',
            self::Rejected => 'danger',
        };
    }
}
