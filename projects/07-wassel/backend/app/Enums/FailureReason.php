<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum FailureReason: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case NoAnswer = 'no_answer';
    case WrongAddress = 'wrong_address';
    case Refused = 'refused';
    case Postponed = 'postponed';
    case NotEnoughCash = 'not_enough_cash';
    case Other = 'other';

    public static function translationKey(): string
    {
        return 'failure_reason';
    }

    public function color(): string
    {
        return match ($this) {
            default => 'danger',
        };
    }
}
