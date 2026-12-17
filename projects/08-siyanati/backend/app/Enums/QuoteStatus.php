<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum QuoteStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Sent = 'sent';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public static function translationKey(): string
    {
        return 'quote_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Sent => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
