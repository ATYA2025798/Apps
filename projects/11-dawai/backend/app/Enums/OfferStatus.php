<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum OfferStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Open = 'open';
    case Reserved = 'reserved';
    case Closed = 'closed';

    public static function translationKey(): string
    {
        return 'offer_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Reserved => 'warning',
            self::Closed => 'gray',
        };
    }
}
